-- Add Knowledge Sharing as a first-class post type.
-- Existing issue rows, replies, accepted solutions, reputation events and attachments are preserved.
-- Apply only through the managed migration runner after backup verification and schema preflight.
ALTER TABLE issues
    MODIFY content_type ENUM('help_request','technical_post','discussion','knowledge_share')
    NOT NULL DEFAULT 'help_request';
