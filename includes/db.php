<?php

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/config.php';

use MongoDB\Client;
use MongoDB\BSON\ObjectId;

class DB {
    private static ?Client $client = null;

    private static function collection(): MongoDB\Collection {
        if (!self::$client) {
            try {
                self::$client = new Client(MONGO_URI);
            } catch (Exception $e) {
                throw new RuntimeException('Koneksi MongoDB gagal: ' . $e->getMessage());
            }
        }

        return self::$client
            ->selectDatabase(MONGO_DB)
            ->selectCollection(MONGO_COLL);
    }

    public static function findAll(): array {
        $cursor = self::collection()->find(
            [],
            ['sort' => ['created_at' => -1]]
        );
        return iterator_to_array($cursor, false);
    }

    public static function insert(array $data): string {
        if (!isset($data['created_at'])) {
            $data['created_at'] = new MongoDB\BSON\UTCDateTime();
        }

        $result = self::collection()->insertOne($data);
        return (string) $result->getInsertedId();
    }

    public static function findById(string $id): ?array {
        try {
            $doc = self::collection()->findOne([
                '_id' => new ObjectId($id)
            ]);

            return $doc ? (array) $doc : null;
        } catch (Exception $e) {
            return null;
        }
    }

    public static function updateStatus(string $id, string $status): bool {
        try {
            self::collection()->updateOne(
                ['_id' => new ObjectId($id)],
                ['$set' => [
                    'status' => $status,
                    'updated_at' => new MongoDB\BSON\UTCDateTime()
                ]]
            );
            return true;
        } catch (Exception $e) {
            return false;
        }
    }


    public static function delete(string $id): bool {
        try {
            self::collection()->deleteOne([
                '_id' => new MongoDB\BSON\ObjectId($id)
            ]);
            return true;
        } catch (Exception $e) {
            return false;
        }
    }
}