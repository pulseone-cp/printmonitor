<?php

namespace Models;

/**
 * Settings model class for managing application settings
 */
class Settings
{
    private ?int $settingId = null;
    private string $key;
    private string $value;
    private string $category;
    private ?string $description = null;
    private ?string $created = null;
    private ?string $updated = null;
    
    // Setting categories
    public const CATEGORY_APPLICATION = 'application';
    public const CATEGORY_EMAIL = 'email';
    public const CATEGORY_API = 'api';
    public const CATEGORY_SYSTEM = 'system';
    public const CATEGORY_UI = 'ui';
    
    // Default settings with their default values
    private static array $defaultSettings = [
        // Application settings
        self::CATEGORY_APPLICATION => [
            'app_name' => 'Printer Monitor',
            'dashboard_refresh_interval' => '300', // in seconds
            'toner_warning_threshold' => '20', // percentage
            'date_format' => 'Y-m-d',
            'time_format' => 'H:i:s',
        ],
        
        // Email notification settings
        self::CATEGORY_EMAIL => [
            'email_notifications_enabled' => '0',
            'smtp_server' => '',
            'smtp_port' => '587',
            'smtp_username' => '',
            'smtp_password' => '',
            'smtp_encryption' => 'tls',
            'notification_recipients' => '',
            'notify_on_low_toner' => '1',
            'notify_on_printer_offline' => '1',
        ],
        
        // API settings
        self::CATEGORY_API => [
            'api_rate_limit' => '100', // requests per minute
            'api_token_expiry' => '86400', // in seconds (24 hours)
        ],
        
        // System settings
        self::CATEGORY_SYSTEM => [
            'log_level' => 'error', // error, warning, info, debug
            'enable_debug_mode' => '0',
            'maintenance_mode' => '0',
        ],
        
        // UI settings
        self::CATEGORY_UI => [
            'theme' => 'default',
            'items_per_page' => '10',
            'show_printer_status_icons' => '1',
        ],
    ];
    
    /**
     * Constructor
     *
     * @param string $key Setting key
     * @param string $value Setting value
     * @param string $category Setting category
     * @param string|null $description Optional description
     */
    public function __construct(string $key = '', string $value = '', string $category = self::CATEGORY_APPLICATION, ?string $description = null)
    {
        $this->key = $key;
        $this->value = $value;
        $this->category = $category;
        $this->description = $description;
    }
    
    /**
     * Get setting ID
     *
     * @return int|null Setting ID or null if not saved
     */
    public function getSettingId(): ?int
    {
        return $this->settingId;
    }
    
    /**
     * Get setting key
     *
     * @return string Setting key
     */
    public function getKey(): string
    {
        return $this->key;
    }
    
    /**
     * Set setting key
     *
     * @param string $key New setting key
     * @return self
     */
    public function setKey(string $key): self
    {
        $this->key = $key;
        return $this;
    }
    
    /**
     * Get setting value
     *
     * @return string Setting value
     */
    public function getSettingValue(): string
    {
        return $this->value;
    }
    
    /**
     * Set setting value
     *
     * @param string $value New setting value
     * @return self
     */
    public function setSettingValue(string $value): self
    {
        $this->value = $value;
        return $this;
    }
    
    /**
     * Get setting category
     *
     * @return string Setting category
     */
    public function getCategory(): string
    {
        return $this->category;
    }
    
    /**
     * Set setting category
     *
     * @param string $category New setting category
     * @return self
     */
    public function setCategory(string $category): self
    {
        $this->category = $category;
        return $this;
    }
    
    /**
     * Get setting description
     *
     * @return string|null Setting description or null if not set
     */
    public function getDescription(): ?string
    {
        return $this->description;
    }
    
    /**
     * Set setting description
     *
     * @param string|null $description New setting description
     * @return self
     */
    public function setDescription(?string $description): self
    {
        $this->description = $description;
        return $this;
    }
    
    /**
     * Get created timestamp
     *
     * @return string|null Created timestamp or null if not set
     */
    public function getCreated(): ?string
    {
        return $this->created;
    }
    
    /**
     * Get updated timestamp
     *
     * @return string|null Updated timestamp or null if not set
     */
    public function getUpdated(): ?string
    {
        return $this->updated;
    }
    
    /**
     * Save setting to database
     *
     * @return bool True if save was successful, false otherwise
     */
    public function save(): bool
    {
        global $d, $DB_PREFIX;
        
        if ($this->settingId === null) {
            // Check if setting already exists
            $existingSetting = self::getByKey($this->key);
            if ($existingSetting) {
                // Update existing setting
                $this->settingId = $existingSetting->getSettingId();
                return $this->update();
            }
            
            // Insert new setting
            try {
                $d->queryPDO(
                    "INSERT INTO {$DB_PREFIX}setting (setting_key, setting_value, category, description, created) 
                     VALUES (?, ?, ?, ?, NOW())",
                    [$this->key, $this->value, $this->category, $this->description]
                );
                
                $this->settingId = $d->lastInsertIdFromPdo();
                return $this->settingId !== null;
            } catch (\Exception $e) {
                return false;
            }
        } else {
            return $this->update();
        }
    }
    
    /**
     * Update existing setting
     *
     * @return bool True if update was successful, false otherwise
     */
    private function update(): bool
    {
        global $d, $DB_PREFIX;
        
        try {
            $d->queryPDO(
                "UPDATE {$DB_PREFIX}setting 
                 SET setting_value = ?, category = ?, description = ?, updated = NOW() 
                 WHERE settingId = ?",
                [$this->value, $this->category, $this->description, $this->settingId]
            );
            
            return true;
        } catch (\Exception $e) {
            return false;
        }
    }
    
    /**
     * Delete setting from database
     *
     * @return bool True if delete was successful, false otherwise
     */
    public function delete(): bool
    {
        if ($this->settingId === null) {
            return false;
        }
        
        global $d, $DB_PREFIX;
        
        try {
            $d->queryPDO(
                "DELETE FROM {$DB_PREFIX}setting WHERE settingId = ?",
                [$this->settingId]
            );
            
            return true;
        } catch (\Exception $e) {
            return false;
        }
    }
    
    /**
     * Get setting by ID
     *
     * @param int $settingId Setting ID
     * @return Settings|null Setting object or null if not found
     */
    public static function getById(int $settingId): ?Settings
    {
        global $d, $DB_PREFIX;
        
        $settingData = $d->fetchOnePDO(
            "SELECT * FROM {$DB_PREFIX}setting WHERE settingId = ?",
            [$settingId]
        );
        
        if (!$settingData) {
            return null;
        }
        
        return self::fromArray($settingData);
    }
    
    /**
     * Get setting by key
     *
     * @param string $key Setting key
     * @return Settings|null Setting object or null if not found
     */
    public static function getByKey(string $key): ?Settings
    {
        global $d, $DB_PREFIX;
        
        $settingData = $d->fetchOnePDO(
            "SELECT * FROM {$DB_PREFIX}setting WHERE setting_key = ?",
            [$key]
        );
        
        if (!$settingData) {
            return null;
        }
        
        return self::fromArray($settingData);
    }
    
    /**
     * Get all settings
     *
     * @param string|null $category Filter by category
     * @return array Array of Settings objects
     */
    public static function getAll(?string $category = null): array
    {
        global $d, $DB_PREFIX;
        
        $query = "SELECT * FROM {$DB_PREFIX}setting";
        $params = [];
        
        if ($category !== null) {
            $query .= " WHERE category = ?";
            $params[] = $category;
        }
        
        $query .= " ORDER BY category, setting_key";
        
        $settingsData = $d->getPDO($query, $params);
        $settings = [];
        
        foreach ($settingsData as $settingData) {
            $settings[] = self::fromArray($settingData);
        }
        
        return $settings;
    }
    
    /**
     * Get setting value by key
     *
     * @param string $key Setting key
     * @param string|null $default Default value if setting not found
     * @return string|null Setting value or default if not found
     */
    public static function getValue(string $key, ?string $default = null): ?string
    {
        $setting = self::getByKey($key);
        
        if ($setting) {
            return $setting->getSettingValue();
        }
        
        // If setting not found in database, check default settings
        foreach (self::$defaultSettings as $category => $settings) {
            if (isset($settings[$key])) {
                return $settings[$key];
            }
        }
        
        return $default;
    }
    
    /**
     * Set setting value by key
     *
     * @param string $key Setting key
     * @param string $value Setting value
     * @param string|null $category Setting category (required for new settings)
     * @param string|null $description Setting description (optional)
     * @return bool True if setting was saved, false otherwise
     */
    public static function setValue(string $key, string $value, ?string $category = null, ?string $description = null): bool
    {
        $setting = self::getByKey($key);
        
        if ($setting) {
            $setting->setValue($value);
            if ($category !== null) {
                $setting->setCategory($category);
            }
            if ($description !== null) {
                $setting->setDescription($description);
            }
        } else {
            if ($category === null) {
                // Try to determine category from default settings
                foreach (self::$defaultSettings as $cat => $settings) {
                    if (isset($settings[$key])) {
                        $category = $cat;
                        break;
                    }
                }
                
                // If category still not found, use application category
                if ($category === null) {
                    $category = self::CATEGORY_APPLICATION;
                }
            }
            
            $setting = new self($key, $value, $category, $description);
        }
        
        return $setting->save();
    }
    
    /**
     * Delete setting by key
     *
     * @param string $key Setting key
     * @return bool True if setting was deleted, false otherwise
     */
    public static function deleteByKey(string $key): bool
    {
        $setting = self::getByKey($key);
        
        if ($setting) {
            return $setting->delete();
        }
        
        return false;
    }
    
    /**
     * Initialize default settings
     *
     * @return void
     */
    public static function initializeDefaults(): void
    {
        global $d, $DB_PREFIX;
        
        // Check if settings table exists
        try {
            $d->query("SELECT 1 FROM {$DB_PREFIX}setting LIMIT 1");
        } catch (\Exception $e) {
            // Table doesn't exist, create it
            $d->query("CREATE TABLE IF NOT EXISTS {$DB_PREFIX}setting (
                settingId INT AUTO_INCREMENT PRIMARY KEY,
                setting_key VARCHAR(100) NOT NULL UNIQUE,
                setting_value TEXT NOT NULL,
                category VARCHAR(50) NOT NULL,
                description TEXT,
                created DATETIME DEFAULT CURRENT_TIMESTAMP,
                updated DATETIME
            )");
        }
        
        // Get existing settings
        $existingSettings = self::getAll();
        $existingKeys = [];
        
        foreach ($existingSettings as $setting) {
            $existingKeys[] = $setting->getKey();
        }
        
        // Insert default settings if they don't exist
        foreach (self::$defaultSettings as $category => $settings) {
            foreach ($settings as $key => $value) {
                if (!in_array($key, $existingKeys)) {
                    $description = self::getDefaultDescription($key);
                    self::setValue($key, $value, $category, $description);
                }
            }
        }
    }
    
    /**
     * Get default description for a setting
     *
     * @param string $key Setting key
     * @return string Description
     */
    private static function getDefaultDescription(string $key): string
    {
        $descriptions = [
            // Application settings
            'app_name' => 'Application name displayed in the browser title and header',
            'dashboard_refresh_interval' => 'Dashboard refresh interval in seconds',
            'toner_warning_threshold' => 'Toner level percentage below which a warning is displayed',
            'date_format' => 'Date format (PHP date format)',
            'time_format' => 'Time format (PHP date format)',
            
            // Email notification settings
            'email_notifications_enabled' => 'Enable or disable email notifications',
            'smtp_server' => 'SMTP server hostname or IP address',
            'smtp_port' => 'SMTP server port',
            'smtp_username' => 'SMTP server username',
            'smtp_password' => 'SMTP server password',
            'smtp_encryption' => 'SMTP encryption type (tls, ssl, or none)',
            'notification_recipients' => 'Comma-separated list of email addresses to receive notifications',
            'notify_on_low_toner' => 'Send notification when toner level is below the warning threshold',
            'notify_on_printer_offline' => 'Send notification when a printer goes offline',
            
            // API settings
            'api_rate_limit' => 'Maximum number of API requests per minute',
            'api_token_expiry' => 'API token expiry time in seconds',
            
            // System settings
            'log_level' => 'Log level (error, warning, info, debug)',
            'enable_debug_mode' => 'Enable or disable debug mode',
            'maintenance_mode' => 'Enable or disable maintenance mode',
            
            // UI settings
            'theme' => 'UI theme',
            'items_per_page' => 'Number of items to display per page in lists',
            'show_printer_status_icons' => 'Show printer status icons in lists',
        ];
        
        return $descriptions[$key] ?? '';
    }
    
    /**
     * Create a Settings object from an array of data
     *
     * @param array $data Setting data
     * @return Settings Settings object
     */
    private static function fromArray(array $data): Settings
    {
        $setting = new self();
        $setting->settingId = (int)$data['settingId'];
        $setting->key = $data['setting_key'];
        $setting->value = $data['setting_value'];
        $setting->category = $data['category'];
        $setting->description = $data['description'];
        $setting->created = $data['created'];
        $setting->updated = $data['updated'];
        
        return $setting;
    }
}