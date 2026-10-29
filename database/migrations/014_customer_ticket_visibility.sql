-- Existing customer inquiries remain private when upgrading.
ALTER TABLE customer_tickets ADD COLUMN is_public BOOLEAN NOT NULL DEFAULT FALSE;
CREATE INDEX idx_customer_tickets_public ON customer_tickets(is_public,created_at,id);
