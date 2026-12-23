<?php
/**
 * Processor Transaksi Persetujuan Owner (PRD F-10 / FR-10)
 * Menjamin perubahan hanya tayang ke publik & AI setelah disetujui Owner,
 * serta menyimpan arsip versi sebelumnya (FR-04.8).
 */

require_once __DIR__ . '/../includes/helpers.php';

function process_owner_decision(
    PDO $pdo,
    int $requestId,
    string $decision, // 'approve' | 'reject'
    int $ownerId,
    string $ownerName,
    string $reviewNotes = ''
): array {
    if (!in_array($decision, ['approve', 'reject'], true)) {
        return ['ok' => false, 'error' => 'Keputusan tidak valid.'];
    }

    $stmt = $pdo->prepare("SELECT * FROM approval_requests WHERE id = :id LIMIT 1");
    $stmt->execute([':id' => $requestId]);
    $req = $stmt->fetch();

    if (!$req) {
        return ['ok' => false, 'error' => 'Pengajuan tidak ditemukan.'];
    }
    if ($req['status'] !== 'pending') {
        return ['ok' => false, 'error' => 'Pengajuan ini sudah diproses sebelumnya (' . $req['status'] . ').'];
    }

    $newData = json_decode((string)$req['new_data_json'], true) ?: [];
    $entityType = $req['entity_type'];
    $entityId = (int)$req['entity_id'];

    $pdo->beginTransaction();
    try {
        $newStatus = $decision === 'approve' ? 'approved' : 'rejected';

        $updReq = $pdo->prepare(
            "UPDATE approval_requests
             SET status = :st, reviewed_by = :rb, review_notes = :rn, reviewed_at = NOW()
             WHERE id = :id"
        );
        $updReq->execute([
            ':st' => $newStatus,
            ':rb' => $ownerId,
            ':rn' => $reviewNotes,
            ':id' => $requestId,
        ]);

        if ($decision === 'approve') {
            if ($entityType === 'product_price' || $entityType === 'product_new') {
                // Simpan arsip versi sebelumnya (FR-04.8)
                $curProdStmt = $pdo->prepare('SELECT * FROM products WHERE id = :id LIMIT 1');
                $curProdStmt->execute([':id' => $entityId]);
                $curProd = $curProdStmt->fetch();
                if ($curProd) {
                    $verStmt = $pdo->prepare(
                        'INSERT INTO product_versions (product_id, snapshot_json, changed_by, change_reason)
                         VALUES (:pid, :snap, :uid, :rsn)'
                    );
                    $verStmt->execute([
                        ':pid'  => $entityId,
                        ':snap' => json_encode($curProd, JSON_UNESCAPED_UNICODE),
                        ':uid'  => $ownerId,
                        ':rsn'  => $req['title'] . ($reviewNotes !== '' ? ' — ' . $reviewNotes : ''),
                    ]);
                }

                $price = isset($newData['price']) && $newData['price'] !== null ? (int)$newData['price'] : null;
                $isConfirmed = $price !== null ? 1 : 0;
                $updProd = $pdo->prepare(
                    "UPDATE products
                     SET price = COALESCE(:price, price),
                         is_price_confirmed = CASE WHEN :has_price = 1 THEN 1 ELSE is_price_confirmed END,
                         name = COALESCE(:name, name),
                         description = COALESCE(:desc, description),
                         extra_note = COALESCE(:note, extra_note),
                         approval_status = 'approved',
                         is_active = 1
                     WHERE id = :id"
                );
                $updProd->execute([
                    ':price'     => $price,
                    ':has_price' => $isConfirmed,
                    ':name'      => $newData['name'] ?? null,
                    ':desc'      => $newData['description'] ?? null,
                    ':note'      => $newData['extra_note'] ?? null,
                    ':id'        => $entityId,
                ]);
            } elseif ($entityType === 'promotion') {
                $updPromo = $pdo->prepare(
                    "UPDATE promotions SET approval_status = 'approved', status = 'active', approved_by = :ab WHERE id = :id"
                );
                $updPromo->execute([':ab' => $ownerId, ':id' => $entityId]);
            } elseif ($entityType === 'special_schedule') {
                $updSpec = $pdo->prepare(
                    "UPDATE special_schedules
                     SET approval_status = 'approved', reviewed_by = :rb, review_notes = :rn
                     WHERE id = :id"
                );
                $updSpec->execute([':rb' => $ownerId, ':rn' => $reviewNotes, ':id' => $entityId]);
            } elseif ($entityType === 'operating_hours') {
                $updHours = $pdo->prepare(
                    "UPDATE operating_hours
                     SET opening_time = :ot, closing_time = :ct, is_closed = :ic, traffic_note = COALESCE(:tn, traffic_note)
                     WHERE id = :id"
                );
                $updHours->execute([
                    ':ot' => $newData['opening_time'] ?? '16:30:00',
                    ':ct' => $newData['closing_time'] ?? '01:00:00',
                    ':ic' => (int)($newData['is_closed'] ?? 0),
                    ':tn' => $newData['traffic_note'] ?? null,
                    ':id' => $entityId,
                ]);
            } elseif ($entityType === 'content') {
                $updCnt = $pdo->prepare(
                    "UPDATE contents SET approval_status = 'approved', status = 'ready_to_publish' WHERE id = :id"
                );
                $updCnt->execute([':id' => $entityId]);
            } elseif ($entityType === 'knowledge_base') {
                $updKb = $pdo->prepare(
                    "UPDATE knowledge_base
                     SET validation_status = 'approved',
                         content = COALESCE(:cnt, content),
                         keywords = COALESCE(:kw, keywords),
                         version = version + 1,
                         updated_by = :ub
                     WHERE id = :id"
                );
                $updKb->execute([
                    ':cnt' => $newData['content'] ?? null,
                    ':kw'  => $newData['keywords'] ?? null,
                    ':ub'  => $ownerId,
                    ':id'  => $entityId,
                ]);
            } elseif ($entityType === 'store_setting') {
                $updSt = $pdo->prepare(
                    "UPDATE store_settings
                     SET store_name = COALESCE(:sn, store_name),
                         tagline = COALESCE(:tg, tagline),
                         description = COALESCE(:ds, description),
                         address = COALESCE(:ad, address),
                         map_url = COALESCE(:mu, map_url),
                         manual_brew_highlight = COALESCE(:mb, manual_brew_highlight),
                         updated_by = :ub
                     WHERE id = 1"
                );
                $updSt->execute([
                    ':sn' => $newData['store_name'] ?? null,
                    ':tg' => $newData['tagline'] ?? null,
                    ':ds' => $newData['description'] ?? null,
                    ':ad' => $newData['address'] ?? null,
                    ':mu' => $newData['map_url'] ?? null,
                    ':mb' => $newData['manual_brew_highlight'] ?? null,
                    ':ub' => $ownerId,
                ]);
            }
        } else {
            // Rejected: tandai entity baru jika masih pending (tidak mengubah data lama yang sudah approved)
            if ($entityType === 'product_new') {
                $pdo->prepare("UPDATE products SET approval_status = 'rejected', is_active = 0 WHERE id = :id")->execute([':id' => $entityId]);
            } elseif ($entityType === 'promotion') {
                $pdo->prepare("UPDATE promotions SET approval_status = 'rejected' WHERE id = :id")->execute([':id' => $entityId]);
            } elseif ($entityType === 'special_schedule') {
                $pdo->prepare("UPDATE special_schedules SET approval_status = 'rejected', reviewed_by = :rb, review_notes = :rn WHERE id = :id")
                    ->execute([':rb' => $ownerId, ':rn' => $reviewNotes, ':id' => $entityId]);
            } elseif ($entityType === 'content') {
                $pdo->prepare("UPDATE contents SET approval_status = 'rejected', status = 'draft' WHERE id = :id")->execute([':id' => $entityId]);
            } elseif ($entityType === 'knowledge_base') {
                $pdo->prepare("UPDATE knowledge_base SET validation_status = 'rejected' WHERE id = :id")->execute([':id' => $entityId]);
            }
        }

        add_audit_log(
            $pdo,
            $ownerId,
            $ownerName . ' (Owner)',
            $decision === 'approve' ? 'APPROVE' : 'REJECT',
            $entityType,
            $entityId,
            ($decision === 'approve' ? 'Menyetujui' : 'Menolak') . " pengajuan [{$req['request_code']}] {$req['title']}" . ($reviewNotes !== '' ? " (Catatan: {$reviewNotes})" : '')
        );

        $pdo->commit();
        return [
            'ok'      => true,
            'message' => ($decision === 'approve' ? 'Pengajuan berhasil disetujui dan langsung tayang!' : 'Pengajuan ditolak dan dicatat ke riwayat audit.'),
        ];
    } catch (Throwable $e) {
        $pdo->rollBack();
        return ['ok' => false, 'error' => 'Gagal memproses persetujuan: ' . $e->getMessage()];
    }
}
