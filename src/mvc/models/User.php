<?php

/**
 * Clase User
 *
 * Modelo para los usuarios en FastLight.
 *
 * Última revisión: 15/10/2025
 *
 * @author Robert Sallent <robertsallent@gmail.com>
 */

class User extends Model{

    
    /** @var array $jsonFields lista de campos JSON que deben convertirse en array PHP. */
    protected static $jsonFields = ['roles'];
    
    
    /** @var array $fillable lista de campos permitidos para asignaciones masivas usando el método create() */
    protected static $fillable = ['displayname', 'email', 'phone', 'password', 'picture'];

    
    /**
     * Retorna un usuario a partir de un teléfono y un email. Lo usaremos
     * en la opción "olvidé mi password".
     *
     * @param string $phone número de teléfono.
     * @param string $email email.
     *
     * @return User|null el usuario recuperado o null si no existe la combinación de email y teléfono.
     */
    public static function getByPhoneAndMail(
        string $phone,
        string $email
    ):?User{
        
        $usuario = QueryBuilder::select('users')
            ->where('phone = ?', $phone)
            ->where('email = ?', $email)
            ->getAndFetch(self::class);

        $usuario?->parseJsonFields();
        return $usuario;
    }
    
         
    /**
     * Método encargado de comprobar que el login es correcto y recuperar el usuario.
     *
     * Permitiremos la identificación por email, teléfono o cualquiera de los dos, esto
     * se configura en el fichero de configuración.
     *
     * Se podrían usar otros campos, pero deben ser únicos y se debe permitir expresamente
     * en el fichero de configuración (por seguridad)
     *
     * @param string $user nombre de usuario (email, teléfono o el campo que vayamos a usar)
     * @param string $password clave del usuario.
     *
     * @return User|null si la identificación es correcta retorna el usuario, en caso contrario NULL.
     */
    public static function authenticate(
        string $user = '',
        #[\SensitiveParameter] string $password = ''
    ):?User{
        $field = strtolower(defined('LOGIN_FIELD') ? LOGIN_FIELD : 'email');
        $query = QueryBuilder::select('users');

        if($field === 'both'){
            $query->where('email = ?', $user)->whereOr('phone = ?', $user);
        }else{
            if(!in_array($field, ['email', 'phone'], true)
                && (!ALLOW_OTHER_LOGIN_FIELD || !preg_match('/\A[a-z_][a-z0-9_]*\z/', $field)))
                throw new ConfigException('El campo de login configurado no está permitido.');

            $query->where("`{$field}` = ?", $user);
        }

        foreach($query->getAndFetchAll(self::class) as $usuario){
            $stored = $usuario->password;

            if(!$usuario->verifyPassword($password))
                continue;

            if(password_needs_rehash($stored, PASSWORD_DEFAULT)){
                $replacement = self::hashPassword($password);
                $updated = QueryBuilder::update('users')
                    ->field('password', $replacement)
                    ->where('id = ?', $usuario->id)
                    ->where('BINARY password = ?', $stored)
                    ->edit();

                if(!$updated)
                    continue;

                $usuario->password = $replacement;
            }

            $usuario->parseJsonFields();
            return $usuario;
        }

        return null;
    }


    /**
     * Comprueba la contraseña de esta cuenta, también al confirmar una operación sensible.
     *
     * @param string $password
     * @return bool
     */
    public function verifyPassword(#[\SensitiveParameter] string $password):bool{
        $stored = $this->password;
        $prepared = self::preparePassword($password);

        // Permite que las cuentas antiguas se sigan migrando en el login.
        return preg_match('/\A[0-9a-f]{32}\z/i', $stored)
            ? hash_equals(strtolower($stored), md5($password))
            : password_verify($prepared, $stored);
    }


    /**
     * Genera el hash que se guarda en la base de datos.
     *
     * @param string $password
     * @return string
     */
    public static function hashPassword(
        #[\SensitiveParameter] string $password
    ):string{
        return password_hash(self::preparePassword($password), PASSWORD_DEFAULT);
    }


    /**
     * Aplica la clave de la aplicación y produce una entrada apta para bcrypt.
     *
     * @param string $password
     * @return string
     */
    private static function preparePassword(
        #[\SensitiveParameter] string $password
    ):string{
        if(!defined('APP_KEY') || strlen(APP_KEY) < 32)
            throw new ConfigException('Configura APP_KEY con una clave privada de al menos 32 caracteres.');

        return hash_hmac('sha256', $password, APP_KEY);
    }


    /**
     * Método que obtiene la lista de roles de un usuario.
     * 
     * Siempre retornará una lista con al menos un rol: el ROLE_USER
     * 
     * @return array lista de roles
     */
    public function getRoles(): array{
        $this->roles[] = 'ROLE_USER';     // garantiza que al menos tenga el ROLE_USER
        $this->roles = array_unique($this->roles);
        return $this->roles;
    }
    

    
    /**
     * Añade uno o más roles al usuario.
     * 
     * Si el usuario está identificado, no tendrá el rol disponible hasta que 
     * cierre la sesión y acceda de nuevo
     * 
     * @param string ...$roles roles a añadir
     * 
     * @return User usuario al que se le acaban de añadir los roles
     */
    public function addRole(string ...$roles):User{
        $this->roles = array_unique(array_merge($this->roles ?? [], $roles));   // añade los roles eliminando duplicados
        return $this;
    }
    
    
    /**
     * Elimina uno o más roles.
     * 
     * Si el usuario está identificado, no apreciará los cambios hasta que 
     * cierre la sesión y acceda de nuevo
     * 
     * @param string ...$roles roles a quitar
     * 
     * @return User el usuario al que se le acaban de quitar los roles
     */
    public function removeRole(string ...$roles):User{
        $this->roles = array_diff($this->roles, $roles);
        return $this;
    }
    
    /**
     * Comprueba si un usuario tiene un determinado rol
     * 
     * @param string $role rol a comprobar
     * 
     * @return bool true si lo tiene o false si no lo tiene
     */
    public function hasRole(string $role):bool{
        return in_array($role, $this->roles);
    }
    
    
    
    /**
     * Comprueba si el usuario tiene todos los roles de una lista
     * 
     * @param array $roles lista de roles a comprobar
     * 
     * @return bool true si tiene todos los roles o false si no tiene alguno de ellos
     */
    public function allRoles(array $roles):bool{
        foreach($roles as $role)
            if(!$this->hasRole($role))
                return false;
                
                return true;
    }
    
    
    
    /**
     * Comprueba si el usuario tiene uno de los roles indicados en una lista
     * 
     * @param array $roles lista de roles a comprobar
     * 
     * @return bool true si tiene alguno de los roles indicados en la lista o false si no tiene ninguno
     */
    public function oneRole(array $roles):bool{
        foreach($roles as $role)
            if($this->hasRole($role))
                return true;
                
                return false;
    }
    
    
    
    /**
     * Permite saber si el usuario es administrador o no
     * 
     * @param string $adminRole nombre del rol de administrador, por defecto ROLE_ADMIN
     * 
     * @return bool true si el usuario está identificado y es administrador, false en caso contrario
     */
    public function isAdmin(string $adminRole = 'ROLE_ADMIN'):bool{
        return $this->hasRole($adminRole);
    }
}
