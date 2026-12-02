USE cafecito;

CREATE TABLE IF NOT EXISTS staff_profiles (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id BIGINT UNSIGNED NOT NULL,
  position VARCHAR(40) NOT NULL,
  secondary_roles VARCHAR(255) NOT NULL DEFAULT '',
  date_joined DATE NULL,
  start_time TIME NULL,
  end_time TIME NULL,
  work_schedule VARCHAR(255) NOT NULL DEFAULT '',
  phone VARCHAR(30) NOT NULL DEFAULT '',
  address VARCHAR(255) NOT NULL DEFAULT '',
  birth_date DATE NULL,
  emergency_contact VARCHAR(100) NOT NULL DEFAULT '',
  emergency_phone VARCHAR(30) NOT NULL DEFAULT '',
  medical_coverage TINYINT(1) NOT NULL DEFAULT 0,
  photo_path VARCHAR(255) NULL,
  employment_status ENUM('active','leave','inactive') NOT NULL DEFAULT 'active',
  notes TEXT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY staff_profiles_user_unique (user_id),
  KEY staff_profiles_position_status (position, employment_status),
  CONSTRAINT staff_profiles_user_fk FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS staff_documents (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  staff_profile_id BIGINT UNSIGNED NOT NULL,
  title VARCHAR(120) NOT NULL,
  file_path VARCHAR(255) NOT NULL,
  mime_type VARCHAR(100) NOT NULL,
  file_size INT UNSIGNED NOT NULL,
  uploaded_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY staff_documents_profile (staff_profile_id),
  CONSTRAINT staff_documents_profile_fk FOREIGN KEY (staff_profile_id) REFERENCES staff_profiles (id) ON DELETE CASCADE
) ENGINE=InnoDB;
