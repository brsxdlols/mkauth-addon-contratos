<?php
require_once __DIR__.'/contract_history.php';

function contratos_finish_signature($db, $uuid, $login, $contact, $photo, $date) {
    // DDL must stay outside the transaction (implicit commit in MariaDB).
    contratos_ensure_history_schema($db);
    if (!$db->begin_transaction()) throw new RuntimeException('Transaction unavailable');
    try {
        foreach (array('contact'=>(int)$contact, 'selfie'=>(int)$photo) as $kind=>$id) {
            if (!$id) continue;
            $table = 'addon_contratos_'.$kind.'_exceptions';
            $condition = $kind === 'contact' ? ' AND revoked IS NULL' : '';
            $stmt = $db->prepare("UPDATE $table SET consumed=UTC_TIMESTAMP() WHERE uuid=? AND id=? AND consumed IS NULL AND expires>UTC_TIMESTAMP()".$condition);
            if (!$stmt) throw new RuntimeException('Exception update unavailable');
            try {
                $stmt->bind_param('si', $uuid, $id);
                if (!$stmt->execute() || $stmt->affected_rows !== 1)
                    throw new RuntimeException('Exception no longer available');
            } finally { $stmt->close(); }
            // Close other active grants without attributing the signature to them.
            $stmt = $db->prepare("UPDATE $table SET expires=UTC_TIMESTAMP() WHERE uuid=? AND consumed IS NULL AND expires>UTC_TIMESTAMP()".$condition);
            if (!$stmt) throw new RuntimeException('Exception closure unavailable');
            try {
                $stmt->bind_param('s',$uuid);
                if (!$stmt->execute()) throw new RuntimeException('Exception closure failed');
            } finally { $stmt->close(); }
        }
        $notes = 'PDF assinado e recebido pelo addon. '.($photo ?
            'Selfie sem detecção de rosto por liberação administrativa #'.$photo.'.' :
            'Presença de rosto verificada na selfie.');
        if ($contact) $notes .= ' Contato dispensado por liberação administrativa #'.$contact.'.';
        if (!contratos_save_history($db,$uuid,$login,12,'assinatura digital',$date,$notes) || !$db->commit())
            throw new RuntimeException('History commit failed');
        return true;
    } catch (Throwable $error) {
        $db->rollback();
        throw $error;
    }
}
