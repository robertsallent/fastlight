<?php

/**
 * AdminController
 *
 * Controlador para las operaciones del administrador
 *
 * Última revisión: 25/03/2026
 *
 * @author Robert Sallent <robert@fastlight.org>
 * @since 1.9.4
 * @since 2.1.0 cambia el nombre de PanelController por AdminController
 * @since 2.1.0 se añade el método exportdb()
 * @since 2.2.0 se añade el método exportdbzip()
 */


class AdminController extends Controller{
    
    
    /**
     * Muestra el panel del administrador
     * 
     * @return ViewResponse
     */
    public function index():ViewResponse{
        // redirige a la operación panel()
        return $this->panel();
    }
 
    
    /**
     * Muestra el panel del administrador
     *
     * @return ViewResponse
     */
    public function panel():ViewResponse{
        
        // comprueba que el usuario tenga el rol adecuado
        Auth::oneRole(ADMIN_PANEL_ROLES);
        
        // carga la vista del panel del administrador
        return view('panel/admin');
    }
    
    
    
    /**
     * Descarga un backup cifrado después de confirmar la identidad del administrador.
     *
     * @return Response
     */
    public function exportdbzip():Response{
        Auth::admin();

        // Una descarga sensible requiere un formulario POST y un token de la sesión.
        if(($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST'){
            header('Allow: POST');
            return new Response('text/plain', 405, 'Method Not Allowed');
        }

        $token = $_POST['csrf_token'] ?? null;
        if(!is_string($token))
            throw new CsrfException('No se recibió un token CSRF válido.');

        // El token de sesión sigue siendo válido si se repite la descarga desde el mismo panel.
        CSRF::check($token);

        // Se comprueba la cuenta actual en la BDD. Su rol o contraseña pueden haber cambiado.
        $admin = User::find((int) Login::user()->id);
        $password = $_POST['password'] ?? null;
        $lastFailure = (int) Session::get('_backup_reauth_failed_at');

        if(time() - $lastFailure < 3){
            Session::error('Espera unos segundos antes de volver a confirmar la contraseña.');
            return redirect('/Admin/panel');
        }

        if(!$admin || !$admin->isAdmin() || !is_string($password) || !$admin->verifyPassword($password)){
            Session::set('_backup_reauth_failed_at', time());
            Session::error('No se pudo confirmar la identidad del administrador.');
            return redirect('/Admin/panel');
        }

        Session::forget('_backup_reauth_failed_at');

        // El directorio es privado y único para que dos peticiones no compartan archivos.
        $directory = sys_get_temp_dir().DIRECTORY_SEPARATOR.'fastlight-backup-'.bin2hex(random_bytes(16));
        if(!@mkdir($directory, 0700)){
            Session::error('No se pudo crear el directorio temporal del backup.');
            return redirect('/Admin/panel');
        }

        // El nombre visible también se usa en Content-Disposition y dentro del ZIP.
        $prefix = preg_replace('/[^a-z0-9_]+/', '_', snake(APP_NAME));
        $baseName = $prefix.'_backup_'.date('Y_m_d_H_i_s');
        $sqlPath = $directory.DIRECTORY_SEPARATOR.$baseName.'.sql';
        $zipPath = $directory.DIRECTORY_SEPARATOR.$baseName.'.zip';
        $previousAbort = ignore_user_abort(true);

        try{
            $this->dumpDatabase($directory, $sqlPath);
            // El ZIP utiliza la misma clave de aplicación que los hashes de login.
            (new File($sqlPath))->zip($baseName.'.zip', $directory, APP_KEY);
            if(!@unlink($sqlPath))
                throw new OSException('No se pudo retirar el volcado temporal.');

            // Libera la sesión y evita que el navegador o un intermediario cachee la copia.
            // El ZIP se transmite desde disco sin cargarlo entero en memoria.
            $stream = @fopen($zipPath, 'rb');
            if($stream === false)
                throw new FileException('No se pudo leer el ZIP del backup.');

            session_write_close();
            header('Content-Type: application/zip');
            header('Content-Disposition: attachment; filename="'.$baseName.'.zip"');
            header('Cache-Control: no-store');
            header('X-Content-Type-Options: nosniff');
            try{
                fpassthru($stream);
            }finally{
                fclose($stream);
            }
        }catch(Throwable $error){
            error_log('FastLight: error al generar o enviar el backup. '.get_class($error));
            if(!headers_sent()){
                if(session_status() !== PHP_SESSION_ACTIVE)
                    session_start();

                Session::error('No se pudo descargar el backup de la base de datos.');
                return redirect('/Admin/panel');
            }
        }finally{
            // También se ejecuta en caso de error o si el cliente corta la descarga.
            foreach([$sqlPath, $zipPath, $directory.DIRECTORY_SEPARATOR.'mysql.cnf'] as $path)
                if(is_file($path) && !@unlink($path))
                    error_log('FastLight: no se pudo retirar un archivo temporal del backup.');

            if(!@rmdir($directory))
                error_log('FastLight: no se pudo retirar el directorio temporal del backup.');
            ignore_user_abort((bool) $previousAbort);
        }

        exit;
    }


    /**
     * Escribe el SQL en un archivo del directorio privado de esta petición.
     *
     * @param string $directory
     * @param string $sqlPath
     * @return void
     */
    private function dumpDatabase(string $directory, string $sqlPath):void{
        $optionsPath = $directory.DIRECTORY_SEPARATOR.'mysql.cnf';

        // Las opciones se leen del config.php. El temporal evita pasar DB_PASS por argumentos.
        // Las comillas y escapes conservan espacios y caracteres especiales en los valores.
        $options = "[client]\n";
        foreach(['host' => DB_HOST, 'port' => DB_PORT, 'user' => DB_USER, 'password' => DB_PASS] as $name => $value){
            $escaped = strtr((string) $value, ["\\" => "\\\\", '"' => '\\"', "\n" => '\\n', "\r" => '\\r', "\t" => '\\t']);
            $options .= $name.'="'.$escaped."\"\n";
        }

        try{
            if(@file_put_contents($optionsPath, $options) !== strlen($options) || !@chmod($optionsPath, 0600))
                throw new OSException('No se pudieron preparar las credenciales del backup.');

            // Un array de argumentos evita que el intérprete de comandos procese los valores.
            // La salida va al SQL y los diagnósticos del cliente quedan fuera de la respuesta HTTP.
            $command = [
                'mariadb-dump', '--defaults-file='.$optionsPath,
                '--protocol=TCP', '--ssl', '--single-transaction',
                '--quick', '--skip-lock-tables', '--skip-add-locks'
            ];

            // En producción se verifica el certificado. MySQL local genera uno autofirmado.
            if(BACKUP_DB_CA !== ''){
                if(!is_readable(BACKUP_DB_CA))
                    throw new ConfigException('El certificado de la CA de MySQL no es legible.');

                $command[] = '--ssl-ca='.BACKUP_DB_CA;
                $command[] = '--ssl-verify-server-cert';
            }elseif(DEBUG && DB_HOST === 'mysql'){
                $command[] = '--skip-ssl-verify-server-cert';
            }else{
                $command[] = '--ssl-verify-server-cert';
            }

            array_push($command, '--', DB_NAME);
            $process = @proc_open($command, [
                0 => ['pipe', 'r'],
                1 => ['file', $sqlPath, 'wb'],
                2 => ['file', '/dev/null', 'wb']
            ], $pipes);

            if(!is_resource($process))
                throw new OSException('No se pudo iniciar el cliente de backup.');

            fclose($pipes[0]);
            if(proc_close($process) !== 0 || !is_file($sqlPath) || filesize($sqlPath) === 0)
                throw new OSException('El cliente no pudo exportar la base de datos.');
        }finally{
            if(is_file($optionsPath) && !@unlink($optionsPath))
                throw new OSException('No se pudo retirar el archivo temporal de credenciales.');
        }
    }
}
