<?php

/** Gestiona los enlaces temporales de recuperación de contraseña. */
class PasswordReset{
    /**
     * Tiempo de validez de un enlace de recuperación, en minutos.
     *
     * @var int
     */
    public const LIFETIME_MINUTES = 30;

    /**
     * Emite un enlace al usuario y sustituye el anterior.
     *
     * @param int $userId
     * @return string|null Token original, o null si se pidió otro hace menos de un minuto.
     */
    public static function issue(int $userId):?string{
        $token = bin2hex(random_bytes(32));
        $hash = hash('sha256', $token);
        $minutes = self::LIFETIME_MINUTES;
        $canIssue = 'issued_at <= UTC_TIMESTAMP() - INTERVAL 1 MINUTE';

        // Se almacena únicamente el hash. issued_at se actualiza al final del UPSERT
        // para que las tres condiciones comparen el momento de la solicitud anterior.
        $statement = DB::get()->prepare("
            INSERT INTO password_resets (iduser, token_hash, issued_at, expires_at)
            VALUES (?, ?, UTC_TIMESTAMP(), UTC_TIMESTAMP() + INTERVAL {$minutes} MINUTE)
            ON DUPLICATE KEY UPDATE
                token_hash = IF({$canIssue}, ?, token_hash),
                expires_at = IF({$canIssue}, UTC_TIMESTAMP() + INTERVAL {$minutes} MINUTE, expires_at),
                issued_at = IF({$canIssue}, UTC_TIMESTAMP(), issued_at)
        ");
        $statement->execute([$userId, $hash, $hash]);

        return $statement->rowCount() > 0 ? $token : null;
    }


    /**
     * Comprueba si el enlace puede usarse, sin consumirlo.
     *
     * @param string $hash
     * @return bool
     */
    public static function isActive(#[\SensitiveParameter] string $hash):bool{
        $statement = DB::get()->prepare(
            'SELECT 1 FROM password_resets WHERE token_hash = ? AND expires_at > UTC_TIMESTAMP()'
        );
        $statement->execute([$hash]);
        return $statement->fetchColumn() !== false;
    }


    /**
     * Retira el enlace si su envío falla, siempre que siga siendo el mismo.
     *
     * @param string $hash
     * @return void
     */
    public static function discard(#[\SensitiveParameter] string $hash):void{
        $statement = DB::get()->prepare('DELETE FROM password_resets WHERE token_hash = ?');
        $statement->execute([$hash]);
    }


    /**
     * Cambia la contraseña y caduca el enlace en la misma transacción.
     *
     * @param string $hash
     * @param string $password
     * @return array{iduser: int, email: string}|null Usuario afectado, si el enlace sigue activo.
     */
    public static function consume(
        #[\SensitiveParameter] string $hash,
        #[\SensitiveParameter] string $password
    ):?array{
        $passwordHash = User::hashPassword($password);
        $db = DB::get();
        $db->beginTransaction();

        try{
            // El bloqueo evita que dos peticiones apliquen el mismo enlace a la vez.
            $statement = $db->prepare("
                SELECT r.iduser, u.email
                FROM password_resets r JOIN users u ON u.id = r.iduser
                WHERE r.token_hash = ? AND r.expires_at > UTC_TIMESTAMP()
                FOR UPDATE
            ");
            $statement->execute([$hash]);
            $user = $statement->fetch(PDO::FETCH_ASSOC);

            if($user === false){
                $db->rollBack();
                return null;
            }

            $db->prepare('UPDATE users SET password = ? WHERE id = ?')
                ->execute([$passwordHash, $user['iduser']]);
            $db->prepare('UPDATE password_resets SET expires_at = UTC_TIMESTAMP() WHERE token_hash = ?')
                ->execute([$hash]);
            $db->commit();

            return ['iduser' => (int) $user['iduser'], 'email' => $user['email']];
        }catch(Throwable $error){
            if($db->inTransaction())
                $db->rollBack();

            throw $error;
        }
    }
}
