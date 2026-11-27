<?php

/**
 * Solicita un enlace de recuperación y permite establecer una nueva contraseña.
 *
 * @author Robert Sallent <robert@fastlight.org>
 */
class ForgotPasswordController extends Controller{

    // Las URLs de recuperación pueden contener un token privado.
    /**
     * Excluye las peticiones de recuperación del registro de visitas.
     *
     * @var bool
     */
    protected bool $trackVisits = false;


    /**
     * Muestra el formulario de solicitud.
     *
     * @return Response
     */
    public function index():Response{
        return view('forgotpassword');
    }


    /**
     * Envía un enlace temporal cuando el correo y el teléfono corresponden a una cuenta.
     *
     * @return Response
     */
    public function send():Response{
        $this->requireMethod('POST');
        CSRF::check();

        $email = $this->request->post('email');
        $phone = $this->request->post('phone');
        $user = $email !== null && $phone !== null ? User::getByPhoneAndMail($phone, $email) : null;

        if($user && ($token = PasswordReset::issue((int) $user->id)) !== null){
            $url = rtrim(APP_URL, '/').'/forgot-password/reset?token='.$token;
            $minutes = PasswordReset::LIFETIME_MINUTES;
            $message = '<p>Hemos recibido una solicitud para cambiar tu contraseña.</p>'
                .'<p><a href="'.e($url).'">Establecer una nueva contraseña</a></p>'
                ."<p>El enlace caduca en {$minutes} minutos. Si no hiciste esta solicitud, puedes ignorar el correo.</p>";

            if(!$this->sendEmail($user->email, 'Recuperación de contraseña', $message))
                PasswordReset::discard(hash('sha256', $token));
        }

        // La respuesta es la misma para evitar mostrar si la cuenta existe.
        Session::success('Si los datos coinciden, recibirás un enlace para cambiar tu contraseña.');
        return redirect('/forgot-password');
    }


    /**
     * Verifica el enlace y muestra el formulario de nueva contraseña.
     *
     * @return Response
     */
    public function reset():Response{
        $this->requireMethod('GET');
        $this->protectResetResponse();

        if(array_key_exists('token', $_GET)){
            Session::forget('_password_reset');
            $this->request->url = '/forgot-password/reset';
            Session::set('_previousUrl', $this->request->url);
            $token = $this->request->get('token');
            if($token === null || !preg_match('/\A[0-9a-f]{64}\z/', $token))
                return $this->expiredLink();

            $hash = hash('sha256', $token);
            if(!PasswordReset::isActive($hash))
                return $this->expiredLink();

            // Se retira el token de la URL. El formulario queda ligado a esta sesión.
            session_regenerate_id(true);
            Session::set('_password_reset', [
                'hash' => $hash,
                'form' => bin2hex(random_bytes(16))
            ]);
            return redirect('/forgot-password/reset');
        }

        $reset = Session::get('_password_reset');
        if($reset === null || !PasswordReset::isActive($reset['hash']))
            return $this->expiredLink();

        return view('resetpassword', ['token' => $reset['form']]);
    }


    /**
     * Valida las dos copias, cambia la contraseña y consume el enlace.
     *
     * @return Response
     */
    public function update():Response{
        $this->requireMethod('POST');
        $this->protectResetResponse();
        CSRF::check();

        $reset = Session::get('_password_reset');
        if($reset === null || !PasswordReset::isActive($reset['hash']))
            return $this->expiredLink();

        // El identificador evita aplicar un formulario antiguo a otro enlace abierto en la sesión.
        $form = $this->request->post('token');
        if($form === null || !hash_equals($reset['form'], $form)){
            Session::error('Vuelve a confirmar la contraseña en el formulario actual.');
            return redirect('/forgot-password/reset');
        }

        // Las contraseñas se leen sin el saneado HTML ni el recorte de espacios de Request::post().
        $password = $_POST['password'] ?? null;
        $confirmation = $_POST['password_confirmation'] ?? null;
        if(!is_string($password) || !is_string($confirmation) || $password !== $confirmation){
            Session::error('Las dos contraseñas deben coincidir.');
            return redirect('/forgot-password/reset');
        }

        $length = preg_match_all('/./us', $password);
        if($length === false || $length < PASSWORD_LENGTH){
            Session::error('La contraseña debe tener al menos '.PASSWORD_LENGTH.' caracteres.');
            return redirect('/forgot-password/reset');
        }

        $user = PasswordReset::consume($reset['hash'], $password);
        if($user === null)
            return $this->expiredLink();

        Session::forget('_password_reset');
        if(Login::check() && (int) Login::user()->id === $user['iduser']){
            Login::unset();
            session_regenerate_id(true);
        }

        // La confirmación en pantalla se muestra aunque falle el correo de aviso.
        $this->sendEmail(
            $user['email'],
            'Contraseña cambiada',
            '<p>Tu contraseña se ha cambiado correctamente.</p><p>Si no lo has hecho tú, contacta con el administrador de la aplicación.</p>'
        );
        Session::success('Tu contraseña se ha cambiado correctamente. Ya puedes iniciar sesión con la nueva.');
        return redirect('/Login');
    }


    /**
     * Olvida el intento de recuperación y redirige para solicitar otro enlace.
     *
     * @return RedirectResponse Redirección al formulario de recuperación.
     */
    private function expiredLink():Response{
        Session::forget('_password_reset');
        Session::error('El enlace no es válido o ha caducado. Solicita uno nuevo.');
        return redirect('/forgot-password');
    }


    /**
     * Exige el método HTTP admitido por la operación.
     *
     * @param string $method Método HTTP admitido, en mayúsculas.
     * @return void
     * @throws MethodNotAllowedException Si la petición usa otro método HTTP.
     */
    private function requireMethod(string $method):void{
        if($this->request->getMethod() !== $method){
            header('Allow: '.$method);
            throw new MethodNotAllowedException('Método HTTP no permitido.');
        }
    }


    /**
     * Indica al navegador que evite almacenar en caché y reenviar como referente la URL de recuperación.
     *
     * @return void
     */
    private function protectResetResponse():void{
        header('Referrer-Policy: no-referrer');
        header('Cache-Control: no-store');
    }


    /**
     * Registra fallos del transporte sin revelar a quién se intentaba enviar el correo.
     *
     * @param string $to
     * @param string $subject
     * @param string $message
     * @return bool
     */
    private function sendEmail(string $to, string $subject, #[\SensitiveParameter] string $message):bool{
        try{
            (new Email(to: $to, subject: $subject, message: $message))->send();
            return true;
        }catch(Throwable $error){
            error_log('FastLight: fallo al enviar un correo de recuperación. '.get_class($error));
            return false;
        }
    }
}
