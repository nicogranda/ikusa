CREATE TABLE whatsapp_messages (
    message_id VARCHAR(191) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY,
    conversation_id VARCHAR(80) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    reply TEXT NOT NULL,
    proposal TEXT NULL,
    confirmed_message_id VARCHAR(191) CHARACTER SET ascii COLLATE ascii_bin NULL,
    sent_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT UNIQUE,
    UNIQUE KEY whatsapp_confirmed_proposal (confirmed_message_id),
    KEY whatsapp_conversation (conversation_id, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE VIEW whatsapp_requests AS
SELECT confirmation.id AS request_id, proposal.conversation_id,
       proposal.proposal AS summary, confirmation.created_at AS confirmed_at
FROM whatsapp_messages confirmation
JOIN whatsapp_messages proposal ON proposal.message_id = confirmation.confirmed_message_id;
