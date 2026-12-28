<?php

    namespace pachno\core\entities;

    use Exception;
    use pachno\core\entities\common\IdentifiableScoped;
    use pachno\core\framework\Context;
    use Webklex\PHPIMAP\Client;
    use Webklex\PHPIMAP\ClientManager;
    use Webklex\PHPIMAP\Folder;
    use Webklex\PHPIMAP\IMAP;

    /**
     * @Table(name="\pachno\core\entities\tables\IncomingEmailAccounts")
     */
    class IncomingEmailAccount extends IdentifiableScoped
    {

        public const SERVER_IMAP = 0;

        public const SERVER_POP3 = 1;

        /**
         * @Column(type="string", length=200)
         */
        protected $_name;

        /**
         * @Column(type="string", length=200)
         */
        protected $_server;

        /**
         * @Column(type="integer", length=10)
         */
        protected $_port;

        /**
         * @Column(type="string", length=200)
         */
        protected $_folder;

        /**
         * @Column(type="integer", length=10)
         */
        protected $_server_type;

        /**
         * @Column(type="boolean")
         */
        protected $_ssl;

        /**
         * @Column(type="boolean")
         */
        protected $_ignore_certificate_validation = false;

        /**
         * @Column(type="boolean")
         */
        protected $_prefer_html = false;

        /**
         * @Column(type="boolean")
         */
        protected $_plaintext_authentication = false;

        /**
         * @Column(type="boolean")
         */
        protected $_keep_email;

        /**
         * @Column(type="string", length=200)
         */
        protected $_username;

        /**
         * @Column(type="string", length=200)
         */
        protected $_password;

        protected $_connection = null;

        protected $_imap_folder = null;

        /**
         * @var Project
         * @Column(type="integer", length=10)
         * @Relates(class="\pachno\core\entities\Project")
         */
        protected $_project;

        /**
         * @var Issuetype
         * @Column(type="integer", length=10)
         * @Relates(class="\pachno\core\entities\Issuetype")
         */
        protected $_issuetype;

        /**
         * @Column(type="integer", length=10)
         */
        protected $_num_last_fetched = 0;

        /**
         * @Column(type="integer", length=10)
         */
        protected $_time_last_fetched = 0;

        public static function getAll()
        {
            return tables\IncomingEmailAccounts::getTable()->getAll();
        }

        public static function getAllByProjectID($project_id)
        {
            return tables\IncomingEmailAccounts::getTable()->getAllByProjectID($project_id);
        }

        /**
         * Return the items name
         *
         * @return string
         */
        public function getName()
        {
            return $this->_name;
        }

        /**
         * Set the edition name
         *
         * @param string $name
         */
        public function setName($name)
        {
            $this->_name = $name;
        }

        public function setFoldername($folder)
        {
            $this->_folder = $folder;
        }

        public function isImap()
        {
            return (bool)$this->getServerType() == self::SERVER_IMAP;
        }

        public function getServerType()
        {
            return $this->_server_type;
        }

        public function setServerType($server_type)
        {
            $this->_server_type = $server_type;
        }

        public function isPop3()
        {
            return (bool)$this->getServerType() == self::SERVER_POP3;
        }

        public function setSSL($ssl)
        {
            $this->_ssl = $ssl;
        }

        public function setKeepEmails($keep_emails)
        {
            $this->_keep_email = $keep_emails;
        }

        public function setPreferHtml($preferHtml)
        {
            $this->_prefer_html = $preferHtml;
        }

        public function prefersHtml()
        {
            return (bool)$this->_prefer_html;
        }

        public function getNumberOfEmailsLastFetched()
        {
            return $this->_num_last_fetched;
        }

        public function setNumberOfEmailsLastFetched($num_last_fetched)
        {
            $this->_num_last_fetched = $num_last_fetched;
        }

        public function getTimeLastFetched()
        {
            return $this->_time_last_fetched;
        }

        public function setTimeLastFetched($time_last_fetched)
        {
            $this->_time_last_fetched = $time_last_fetched;
        }

        /**
         * Disconnects this account from the imap resource         *
         */
        public function disconnect()
        {
            if ($this->_connection instanceof Client) {
                if (!$this->doesKeepEmails()) {
                    $this->_connection->expunge();
                }
                $this->_connection->disconnect();
            }
            $this->_connection = null;
            $this->_imap_folder = null;
        }

        public function doesKeepEmails()
        {
            return (bool)$this->_keep_email;
        }

        /**
         * Returns the IMAP client
         *
         * @return Client|null
         */
        public function getConnection()
        {
            return $this->_connection;
        }

        /**
         * Returns imap overview objects for all unread emails on this account
         *
         * @return array
         */
        public function getUnprocessedEmails($limit = null)
        {
            $this->connect();
            $query = $this->_imap_folder->messages()->whereUnseen();
            if ($limit !== null) {
                $query->limit((int)$limit);
            }

            return $query->get()->all();
        }

        /**
         * Create an imap connection for this account
         */
        public function connect()
        {
            if ($this->_connection instanceof Client && $this->_imap_folder instanceof Folder) {
                return;
            }

            if (!$this->isImap()) {
                throw new Exception(Context::getI18n()->__('POP3 incoming email accounts require the PHP IMAP extension and are not supported on PHP 8.5. Please use an IMAP account instead.'));
            }

            $connection = null;
            try {
                $manager = new ClientManager([
                    'default' => 'pachno',
                    'accounts' => [
                        'pachno' => [
                            'host' => $this->getServer(),
                            'port' => (int)$this->getPort(),
                            'protocol' => 'imap',
                            'encryption' => $this->usesSSL() ? 'ssl' : 'notls',
                            'validate_cert' => !$this->doesIgnoreCertificateValidation(),
                            'username' => $this->getUsername(),
                            'password' => $this->getPassword(),
                            'authentication' => null,
                            'timeout' => 30,
                            'options' => [
                                'fetch' => IMAP::FT_UID,
                                'sequence' => IMAP::ST_UID,
                            ],
                        ],
                    ],
                ]);
                $connection = $manager->account('pachno');
                $connection->connect();

                $folder_name = $this->getFoldername() ?: 'INBOX';
                $folder = $connection->getFolder($folder_name);
                if (!$folder instanceof Folder) {
                    throw new Exception("Folder '$folder_name' was not found");
                }

                $this->_connection = $connection;
                $this->_imap_folder = $folder;
            } catch (\Throwable $e) {
                if ($connection instanceof Client) {
                    try {
                        $connection->disconnect();
                    } catch (\Throwable $ignored) {
                    }
                }
                $error = $e->getMessage();
                throw new Exception(Context::getI18n()->__('Could not connect to the specified email server(%connection_string): %error_message', ['%connection_string' => $this->getConnectionString(), '%error_message' => $error]));
            }
        }

        public function usesPlaintextAuthentication()
        {
            return $this->_plaintext_authentication;
        }

        /**
         * Retrieve the imap connection string for this account
         *
         * @return string
         */
        public function getConnectionString()
        {
            $conn_string = "{" . $this->getServer() . ":" . $this->getPort() . "/";
            $conn_string .= ($this->getServerType() == self::SERVER_IMAP) ? "imap" : "pop3";

            if ($this->usesSSL())
                $conn_string .= "/ssl";
            if ($this->doesIgnoreCertificateValidation())
                $conn_string .= "/novalidate-cert";

            $conn_string .= "}";
            $conn_string .= ($this->getFoldername() == '') ? "INBOX" : $this->getFoldername();

            return $conn_string;
        }

        public function getServer()
        {
            return $this->_server;
        }

        public function setServer($server)
        {
            $this->_server = $server;
        }

        public function getPort()
        {
            return $this->_port;
        }

        public function setPort($port)
        {
            $this->_port = $port;
        }

        public function usesSSL()
        {
            return (bool)$this->_ssl;
        }

        public function doesIgnoreCertificateValidation()
        {
            return $this->_ignore_certificate_validation;
        }

        public function getFoldername()
        {
            return $this->_folder;
        }

        public function getUsername()
        {
            return $this->_username;
        }

        public function setUsername($username)
        {
            $this->_username = $username;
        }

        public function getPassword()
        {
            return $this->_password;
        }

        public function setPassword($password)
        {
            $this->_password = $password;
        }

        /**
         * Takes an email object and looks up details for this particular email
         * Returns the primary body and the mime type
         * Sets the message for deletion when chosen to do not keep emails
         *
         * @param stdObject $email
         *
         * @return IncomingEmailMessage the message
         */
        public function getMessage($email)
        {
            $message = new IncomingEmailMessage($email);
            $message->fetch();
            if (!$this->doesKeepEmails()) {
                $email->delete(false);
            }

            return $message;
        }

        /**
         * Returns number of unread emails on this account
         *
         * @return integer
         */
        public function getUnreadCount()
        {
            $this->connect();

            return $this->_imap_folder->messages()->whereUnseen()->count();
        }

        /**
         * Returns the project associated with this account
         *
         * @return Project
         */
        public function getProject()
        {
            return $this->_b2dbLazyLoad('_project');
        }

        public function setProject($project)
        {
            $this->_project = $project;
        }

        public function getIssuetypeID()
        {
            $issuetype = $this->getIssuetype();

            return ($issuetype instanceof Issuetype) ? $issuetype->getID() : null;
        }

        /**
         * Returns the issuetype associated with this account
         *
         * @return Issuetype
         */
        public function getIssuetype()
        {
            return $this->_b2dbLazyLoad('_issuetype');
        }

        public function setIssuetype($issuetype)
        {
            $this->_issuetype = $issuetype;
        }

        public function setIgnoreCertificateValidation($value = true)
        {
            $this->_ignore_certificate_validation = $value;
        }

        public function setUsePlaintextAuthentication($value = true)
        {
            $this->_plaintext_authentication = $value;
        }

        public function doesUsePlaintextAuthentication()
        {
            return $this->usesPlaintextAuthentication();
        }

    }
