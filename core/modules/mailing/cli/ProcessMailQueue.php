<?php

    namespace pachno\core\modules\mailing\cli;

    use Exception;
    use pachno\core\entities\tables\MailQueueTable;
    use pachno\core\framework\cli\Command;
    use pachno\core\framework\Context;

    /**
     * CLI command class, main -> help
     *
     * @author Daniel Andre Eikeland <zegenie@zegeniestudios.net>
     * @version 3.1
     * @license http://opensource.org/licenses/MPL-2.0 Mozilla Public License 2.0 (MPL 2.0)
     * @package pachno
     * @subpackage core
     */

    /**
     * CLI command class, main -> help
     *
     * @package pachno
     * @subpackage core
     */
    class ProcessMailQueue extends Command
    {

        public function do_execute()
        {

            $mailing = Context::getModule('mailing');
            if (!$mailing->isOutgoingNotificationsEnabled()) {
                $this->cliEcho("Outgoing email notifications are disabled.\n", 'red', 'bold');
                $this->cliEcho("\n");

                return;
            }
            if (!$mailing->getMailingUrl()) {
                $this->cliEcho("You must configure the mailing url via the web interface before you can use this feature.\n", 'red', 'bold');
                $this->cliEcho("\n");

                return;
            }

            $this->cliEcho("Processing mail queue ... \n", 'white', 'bold');
            $limit = $this->getProvidedArgument('limit', null);
            $messages = MailQueueTable::getTable()->getQueuedMessages($limit);

            $this->cliEcho("Email(s) to process: ");
            $this->cliEcho(count($messages) . "\n", 'white', 'bold');

            if ($this->getProvidedArgument('test', 'no') == 'no') {
                if (count($messages) > 0) {
                    $processed_messages = [];
                    try {
                        foreach ($messages as $message_id => $message) {
                            $mailing->mail($message);
                            $processed_messages[] = $message_id;
                        }
                    } catch (Exception $e) {
                        throw $e;
                    }

                    if (count($processed_messages)) {
                        MailQueueTable::getTable()->deleteProcessedMessages($processed_messages);
                        $this->cliEcho("Emails successfully processed: ");
                        $this->cliEcho(count($processed_messages) . "\n", 'green', 'bold');
                    }
                }
            } else {
                $this->cliEcho("Not processing queue...\n");
            }
        }

        protected function _setup()
        {
            $this->_command_name = 'process_mail_queue';
            $this->_description = "Processes emails waiting to be sent";
            $this->addOptionalArgument('test', "Set to 'yes' or 'no' to do a test run");
            $this->addOptionalArgument('limit', "Specify a limit to only process a certain number of emails");
            $this->setScoped();
        }

    }
