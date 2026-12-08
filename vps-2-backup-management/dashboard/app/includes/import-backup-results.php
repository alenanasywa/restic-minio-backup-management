<?php

declare(strict_types=1);

function importBackupResults(PDO $pdo, string $resultFile): array
{
    if (!is_readable($resultFile)) {
        throw new RuntimeException('File hasil backup tidak dapat dibaca.');
    }

    $handle = fopen($resultFile, 'r');
    if ($handle === false) {
        throw new RuntimeException('File hasil backup gagal dibuka.');
    }

    $imported = 0;
    $skipped = 0;

    try {
        $pdo->beginTransaction();

        $checkEvent = $pdo->prepare(
            'SELECT event_hash FROM backup_import_events WHERE event_hash = :event_hash'
        );

        $saveEvent = $pdo->prepare(
            'INSERT INTO backup_import_events (event_hash) VALUES (:event_hash)'
        );

        $checkCustomer = $pdo->prepare(
            'SELECT id FROM customers WHERE id = :customer_id'
        );

        $insertBackup = $pdo->prepare(
            'INSERT INTO backups (
                customer_id,
                backup_name,
                snapshot_id,
                status,
                backup_size,
                created_at
            ) VALUES (
                :customer_id,
                :backup_name,
                :snapshot_id,
                :status,
                :backup_size,
                :created_at
            )'
        );

        while (($line = fgets($handle)) !== false) {
            $trimmedLine = trim($line);
            if ($trimmedLine === '') {
                continue;
            }

            $data = json_decode($trimmedLine, true, 512, JSON_THROW_ON_ERROR);

            if (
                !is_array($data) ||
                !isset(
                    $data['customer_id'],
                    $data['backup_name'],
                    $data['status'],
                    $data['backup_size'],
                    $data['created_at']
                )
            ) {
                throw new RuntimeException('Format hasil backup tidak lengkap.');
            }

            if (!in_array($data['status'], ['success', 'failed'], true)) {
                throw new RuntimeException('Status backup tidak valid.');
            }

            if (
                !is_numeric($data['customer_id']) ||
                !is_numeric($data['backup_size']) ||
                (int) $data['customer_id'] <= 0 ||
                (float) $data['backup_size'] < 0 ||
                !is_string($data['backup_name']) ||
                $data['backup_name'] === ''
            ) {
                throw new RuntimeException('Data hasil backup tidak valid.');
            }

            $snapshotId = $data['snapshot_id'] ?? null;
            if ($snapshotId !== null && !is_string($snapshotId)) {
                throw new RuntimeException('Snapshot ID tidak valid.');
            }

            $createdAt = (new DateTimeImmutable((string) $data['created_at']))
                ->setTimezone(new DateTimeZone('Asia/Jakarta'))
                ->format('Y-m-d H:i:s');

            // Identitas unik berdasarkan isi baris JSONL untuk mencegah duplikasi impor.
            $eventHash = hash('sha256', $trimmedLine);

            $checkEvent->execute([':event_hash' => $eventHash]);
            if ($checkEvent->fetch()) {
                $skipped++;
                continue;
            }

            // Pastikan ID pelanggan tersedia sebelum menyimpan data backup.
            $customerId = (int) $data['customer_id'];
            $checkCustomer->execute([':customer_id' => $customerId]);
            if (!$checkCustomer->fetch()) {
                throw new RuntimeException('ID pelanggan tidak ditemukan.');
            }

            $saveEvent->execute([':event_hash' => $eventHash]);

            $insertBackup->execute([
                ':customer_id' => $customerId,
                ':backup_name' => $data['backup_name'],
                ':snapshot_id' => $snapshotId,
                ':status' => $data['status'],
                ':backup_size' => (int) $data['backup_size'],
                ':created_at' => $createdAt,
            ]);

            $imported++;
        }

        if (!feof($handle)) {
            throw new RuntimeException('Gagal membaca seluruh file hasil backup.');
        }

        $pdo->commit();

        return [
            'imported' => $imported,
            'skipped' => $skipped,
        ];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        throw $e;
    } finally {
        fclose($handle);
    }
}
