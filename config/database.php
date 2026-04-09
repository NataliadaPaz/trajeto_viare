<?php
// ARQUIVO: /destino_certo/config/database.php
// Conexão PDO singleton com MySQL

class Database {
    private static ?PDO $instance = null;

    private const HOST = 'localhost';
    private const DBNAME = 'destino_certo';
    private const USER = 'root';
    private const PASS = '';
    private const CHARSET = 'utf8mb4';

    // Retorna instância única da conexão PDO
    public static function getConnection(): PDO {
        if (self::$instance === null) {
            $dsn = 'mysql:host=' . self::HOST . ';dbname=' . self::DBNAME . ';charset=' . self::CHARSET;
            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ];
            try {
                self::$instance = new PDO($dsn, self::USER, self::PASS, $options);
            } catch (PDOException $e) {
                die('Erro de conexão com o banco de dados: ' . $e->getMessage());
            }
        }
        return self::$instance;
    }

    // Impede clonagem e desserialização
    private function __construct() {}
    private function __clone() {}
    public function __wakeup() {
        throw new \Exception("Não é permitido desserializar singleton.");
    }
}
