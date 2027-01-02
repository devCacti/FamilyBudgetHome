<?php

declare(strict_types=1);

use console\controllers\RbacController;

// Inicializar a base de dados SQLite isolada (schema + RBAC) antes das transações por teste do Codeception
(static function (): void {
    $config = require dirname(__DIR__, 2) . '/config/codeception-local.php';
    $oldApp = Yii::$app;

    $app = new \yii\web\Application($config);
    $db = $app->db;

    if ($db->driverName === 'sqlite') {
        $rbacSchemaPath = Yii::getAlias('@yii/rbac/migrations/schema-sqlite.sql');
        $rbacSql = (string) file_get_contents($rbacSchemaPath);
        foreach (array_filter(array_map('trim', explode(';', $rbacSql))) as $statement) {
            // Remover comentários de bloco no início do statement
            $clean = trim((string) preg_replace('#/\*.*?\*/#s', '', $statement));
            if ($clean !== '') {
                $db->createCommand($clean)->execute();
            }
        }

        $domainStatements = [
            'PRAGMA foreign_keys = OFF',
            'DROP TABLE IF EXISTS "convite_user"',
            'DROP TABLE IF EXISTS "convite"',
            'DROP TABLE IF EXISTS "despesa"',
            'DROP TABLE IF EXISTS "atribuicao_bolsa"',
            'DROP TABLE IF EXISTS "bolsa"',
            'DROP TABLE IF EXISTS "rendimento"',
            'DROP TABLE IF EXISTS "orcamento"',
            'DROP TABLE IF EXISTS "membro_familia"',
            'DROP TABLE IF EXISTS "familia"',
            'DROP TABLE IF EXISTS "codigo"',
            'DROP TABLE IF EXISTS "user"',
            'PRAGMA foreign_keys = ON',
            'CREATE TABLE "user" (
                "id" INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL,
                "username" VARCHAR(255) NOT NULL UNIQUE,
                "auth_key" VARCHAR(32) NOT NULL,
                "password_hash" VARCHAR(255) NOT NULL,
                "password_reset_token" VARCHAR(255) UNIQUE,
                "verification_token" VARCHAR(255) DEFAULT NULL,
                "email" VARCHAR(255) NOT NULL UNIQUE,
                "status" SMALLINT NOT NULL DEFAULT 10,
                "created_at" INTEGER NOT NULL,
                "updated_at" INTEGER NOT NULL
            )',
            'CREATE TABLE "codigo" (
                "id" INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL,
                "codigo" VARCHAR(255) NOT NULL,
                "descricao" VARCHAR(255) NOT NULL,
                "created_at" INTEGER NOT NULL,
                "updated_at" INTEGER NOT NULL,
                "deleted_at" INTEGER DEFAULT NULL
            )',
            'CREATE TABLE "familia" (
                "id" INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL,
                "nome" VARCHAR(255) NOT NULL,
                "id_codigo" INTEGER DEFAULT NULL,
                "permitir_exceder_orcamento" INTEGER DEFAULT 1,
                "permitir_exceder_bolsa" INTEGER DEFAULT 1,
                "created_at" INTEGER NOT NULL,
                "updated_at" INTEGER NOT NULL,
                "deleted_at" INTEGER DEFAULT NULL,
                FOREIGN KEY ("id_codigo") REFERENCES "codigo" ("id") ON DELETE SET NULL
            )',
            'CREATE TABLE "membro_familia" (
                "id_familia" INTEGER NOT NULL,
                "id_user" INTEGER NOT NULL,
                "created_at" INTEGER NOT NULL,
                "updated_at" INTEGER NOT NULL,
                "deleted_at" INTEGER DEFAULT NULL,
                PRIMARY KEY ("id_familia", "id_user"),
                FOREIGN KEY ("id_familia") REFERENCES "familia" ("id") ON DELETE CASCADE,
                FOREIGN KEY ("id_user") REFERENCES "user" ("id") ON DELETE CASCADE
            )',
            'CREATE TABLE "orcamento" (
                "id" INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL,
                "id_familia" INTEGER NOT NULL,
                "mes" INTEGER NOT NULL,
                "ano" INTEGER NOT NULL,
                "created_at" INTEGER NOT NULL,
                "updated_at" INTEGER NOT NULL,
                "deleted_at" INTEGER DEFAULT NULL,
                FOREIGN KEY ("id_familia") REFERENCES "familia" ("id") ON DELETE CASCADE
            )',
            'CREATE TABLE "rendimento" (
                "id" INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL,
                "id_orcamento" INTEGER NOT NULL,
                "id_criador" INTEGER NOT NULL,
                "id_rendimento_original" INTEGER DEFAULT NULL,
                "nome" VARCHAR(255) NOT NULL,
                "valor" REAL NOT NULL,
                "mensal" INTEGER NOT NULL DEFAULT 1,
                "created_at" INTEGER NOT NULL,
                "updated_at" INTEGER NOT NULL,
                "deleted_at" INTEGER DEFAULT NULL,
                FOREIGN KEY ("id_orcamento") REFERENCES "orcamento" ("id") ON DELETE CASCADE,
                FOREIGN KEY ("id_criador") REFERENCES "user" ("id") ON DELETE CASCADE
            )',
            'CREATE TABLE "bolsa" (
                "id" INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL,
                "id_orcamento" INTEGER NOT NULL,
                "nome" VARCHAR(255) NOT NULL,
                "valor_alocado" REAL NOT NULL,
                "mensal" INTEGER NOT NULL DEFAULT 1,
                "created_at" INTEGER NOT NULL,
                "updated_at" INTEGER NOT NULL,
                "deleted_at" INTEGER DEFAULT NULL,
                FOREIGN KEY ("id_orcamento") REFERENCES "orcamento" ("id") ON DELETE CASCADE
            )',
            'CREATE TABLE "atribuicao_bolsa" (
                "id_bolsa" INTEGER NOT NULL,
                "id_user" INTEGER NOT NULL,
                "created_at" INTEGER NOT NULL,
                "updated_at" INTEGER NOT NULL,
                "deleted_at" INTEGER DEFAULT NULL,
                PRIMARY KEY ("id_bolsa", "id_user"),
                FOREIGN KEY ("id_bolsa") REFERENCES "bolsa" ("id") ON DELETE CASCADE,
                FOREIGN KEY ("id_user") REFERENCES "user" ("id") ON DELETE CASCADE
            )',
            'CREATE TABLE "despesa" (
                "id" INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL,
                "id_bolsa" INTEGER NOT NULL,
                "id_criador" INTEGER NOT NULL,
                "nome" VARCHAR(255) NOT NULL,
                "valor" REAL NOT NULL,
                "mensal" INTEGER NOT NULL DEFAULT 0,
                "created_at" INTEGER NOT NULL,
                "updated_at" INTEGER NOT NULL,
                "deleted_at" INTEGER DEFAULT NULL,
                FOREIGN KEY ("id_bolsa") REFERENCES "bolsa" ("id") ON DELETE CASCADE,
                FOREIGN KEY ("id_criador") REFERENCES "user" ("id") ON DELETE CASCADE
            )',
            'CREATE TABLE "convite" (
                "id" INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL,
                "id_familia" INTEGER NOT NULL,
                "id_codigo" INTEGER DEFAULT NULL,
                "numero_usos" INTEGER NOT NULL,
                "created_at" INTEGER NOT NULL,
                "updated_at" INTEGER NOT NULL,
                "deleted_at" INTEGER DEFAULT NULL,
                FOREIGN KEY ("id_familia") REFERENCES "familia" ("id") ON DELETE CASCADE,
                FOREIGN KEY ("id_codigo") REFERENCES "codigo" ("id") ON DELETE SET NULL
            )',
            'CREATE TABLE "convite_user" (
                "id" INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL,
                "id_convite" INTEGER NOT NULL,
                "id_user" INTEGER NOT NULL,
                "usado_em" INTEGER DEFAULT NULL,
                "created_at" INTEGER NOT NULL,
                "updated_at" INTEGER NOT NULL,
                "deleted_at" INTEGER DEFAULT NULL,
                FOREIGN KEY ("id_convite") REFERENCES "convite" ("id") ON DELETE CASCADE,
                FOREIGN KEY ("id_user") REFERENCES "user" ("id") ON DELETE CASCADE
            )',
        ];

        foreach ($domainStatements as $sql) {
            $db->createCommand($sql)->execute();
        }

        $rbac = new RbacController('rbac', $app);
        $rbac->actionInit();
    }

    $db->close();
    Yii::$app = $oldApp;
})();
