<?php

    namespace pachno\core\entities;

    use Webklex\PHPIMAP\Message as ImapMessage;

    class IncomingEmailMessage
    {

        protected ImapMessage $message;

        protected $attachments = null;

        public function __construct($message)
        {
            if (!$message instanceof ImapMessage) {
                throw new \InvalidArgumentException('IncomingEmailMessage expects a Webklex IMAP message');
            }
            $this->message = $message;
        }

        public function fetch(): bool
        {
            return true;
        }

        public function getBodyHTML(): string
        {
            return $this->message->getHTMLBody();
        }

        public function getBodyPlain(): string
        {
            return $this->message->getTextBody();
        }

        /**
         * Get message attachments
         *
         * @return array
         */
        public function getAttachments(): array
        {
            if ($this->attachments === null) {
                $this->attachments = [];
                foreach ($this->message->getAttachments() as $attachment) {
                    $mime_type = $attachment->getContentType() ?: $attachment->getMimeType() ?: 'application/octet-stream';
                    [$type, $subtype] = array_pad(explode('/', $mime_type, 2), 2, 'octet-stream');
                    $filename = $attachment->getName() ?: $attachment->getFilename() ?: 'attachment';
                    $this->attachments[] = [
                        'type' => $type,
                        'subtype' => $subtype,
                        'filename' => $filename,
                        'data' => $attachment->getContent(),
                        'inline' => false,
                    ];
                }
            }

            return $this->attachments;
        }

        public function hasAttachments(): bool
        {
            return $this->message->hasAttachments();
        }

    }
