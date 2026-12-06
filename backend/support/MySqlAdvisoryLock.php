<?php

namespace App\Support;

use PDO;

class MySqlAdvisoryLock {

    public static function acquire(PDO $connection, $namespace, $key) {
        $name = substr($namespace, 0, 3) . '_' .
            substr(hash('sha256', (string)$key), 0, 60);

        $statement = $connection->prepare('SELECT GET_LOCK(:name, 5)');
        $statement->execute([':name' => $name]);

        if ((int)$statement->fetchColumn() !== 1) {
            throw new \RuntimeException(
                "No fue posible asegurar el registro. Inténtalo nuevamente."
            );
        }

        return $name;
    }

    public static function release(PDO $connection, $name) {
        $statement = $connection->prepare('SELECT RELEASE_LOCK(:name)');
        $statement->execute([':name' => $name]);
        $released = $statement->fetchColumn();

        if ((int)$released !== 1) {
            throw new \RuntimeException(
                "No fue posible liberar el bloqueo de la base de datos."
            );
        }
    }
}
