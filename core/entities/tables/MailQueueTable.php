<?php

    namespace pachno\core\entities\tables;

    use b2db\Criterion;
    use b2db\Insertion;
    use b2db\QueryColumnSort;
    use pachno\core\framework;
    use Symfony\Component\Mime\Address;
    use Symfony\Component\Mime\Email;

    /**
     * @Table(name="mailing_queue")
     */
    class MailQueueTable extends ScopedTable
    {

        public const B2DB_TABLE_VERSION = 1;

        public const B2DBNAME = 'mailing_queue';

        public const ID = 'mailing_queue.id';

        public const MESSAGE = 'mailing_queue.headers';

        public const DATE = 'mailing_queue.date';

        public const SCOPE = 'mailing_queue.scope';

        public const SUBJECT = 'mailing_queue.subject';

        public const FROM = 'mailing_queue.from';

        public const TO = 'mailing_queue.to';

        public const MESSAGE_HTML = 'mailing_queue.part';

        public function addMailToQueue(Email $mail)
        {
            $from = [];
            foreach ($mail->getFrom() as $address) {
                $from[$address->getAddress()] = $address->getName();
            }
            $to = [];
            foreach ($mail->getTo() as $address) {
                $to[$address->getAddress()] = $address->getName();
            }
            $text = $mail->getTextBody();
            $html = $mail->getHtmlBody();
            if (is_resource($text)) {
                $text = stream_get_contents($text);
            }
            if (is_resource($html)) {
                $html = stream_get_contents($html);
            }

            $insertion = new Insertion();
            $insertion->add(self::SUBJECT, (string)$mail->getSubject());
            $insertion->add(self::FROM, serialize($from));
            $insertion->add(self::TO, serialize($to));
            $insertion->add(self::MESSAGE, is_string($text) ? $text : '');
            $insertion->add(self::MESSAGE_HTML, is_string($html) ? $html : '');
            $insertion->add(self::DATE, NOW);
            $insertion->add(self::SCOPE, framework\Context::getScope()->getID());

            $res = $this->rawInsert($insertion);

            return $res->getInsertID();
        }

        public function getQueuedMessages($limit = null)
        {
            $query = $this->getQuery();
            $query->where(self::SCOPE, framework\Context::getScope()->getID());
            if ($limit !== null) {
                $query->setLimit($limit);
            }
            $query->addOrderBy(self::DATE, QueryColumnSort::SORT_ASC);

            $messages = [];
            $res = $this->rawSelect($query);

            if ($res) {
                while ($row = $res->getNextRow()) {
                    $message = new Email();
                    $message->subject((string)$row->get(self::SUBJECT));
                    $from = unserialize((string)$row->get(self::FROM), ['allowed_classes' => false]);
                    if (is_array($from)) {
                        foreach ($from as $address => $name) {
                            if (is_string($address) && $address !== '') {
                                $message->from(new Address($address, (string)$name));
                            }
                        }
                    }
                    $to = unserialize((string)$row->get(self::TO), ['allowed_classes' => false]);
                    if (is_array($to)) {
                        foreach ($to as $address => $name) {
                            if (is_string($address) && $address !== '') {
                                $message->addTo(new Address($address, (string)$name));
                            }
                        }
                    }
                    $message->text((string)$row->get(self::MESSAGE));
                    $html = $row->get(self::MESSAGE_HTML);
                    if (is_string($html) && $html !== '' && !preg_match('/^(?:a|O|C|s):\d+:/', $html)) {
                        $message->html($html);
                    }

                    $messages[$row->get(self::ID)] = $message;
                }
            }

            return $messages;
        }

        public function deleteProcessedMessages($ids)
        {
            $query = $this->getQuery();
            $query->where(self::ID, (array)$ids, Criterion::IN);
            $query->where(self::SCOPE, framework\Context::getScope()->getID());

            $res = $this->rawDelete($query);
        }

        protected function initialize(): void
        {
            parent::setup(self::B2DBNAME, self::ID);
            parent::addVarchar(self::SUBJECT, 255);
            parent::addVarchar(self::FROM, 255);
            parent::addText(self::TO);
            parent::addText(self::MESSAGE);
            parent::addText(self::MESSAGE_HTML);
            parent::addInteger(self::DATE, 10);
        }

    }
