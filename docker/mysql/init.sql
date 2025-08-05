CREATE
DATABASE IF NOT EXISTS git_analytics;
USE
git_analytics;

-- Repositories Tabelle
CREATE TABLE repositories
(
    id           INT PRIMARY KEY AUTO_INCREMENT,
    name         VARCHAR(255) NOT NULL,
    url          VARCHAR(500) NOT NULL,
    access_token VARCHAR(500) NULL,
    ssh_key      TEXT NULL,
    is_active    BOOLEAN   DEFAULT TRUE,
    last_sync    DATETIME NULL,
    created_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY unique_url (url)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Contributors Tabelle
CREATE TABLE contributors
(
    id         INT PRIMARY KEY AUTO_INCREMENT,
    name       VARCHAR(255) NOT NULL,
    email      VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_email (email),
    INDEX      idx_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Branches Tabelle
CREATE TABLE branches
(
    id               INT PRIMARY KEY AUTO_INCREMENT,
    repository_id    INT          NOT NULL,
    name             VARCHAR(255) NOT NULL,
    is_active        BOOLEAN   DEFAULT TRUE,
    is_tracked       BOOLEAN   DEFAULT TRUE,
    last_commit_date DATETIME NULL,
    status           ENUM('active', 'sleeping', 'inactive') DEFAULT 'inactive',
    created_at       TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at       TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (repository_id) REFERENCES repositories (id) ON DELETE CASCADE,
    UNIQUE KEY unique_repo_branch (repository_id, name),
    INDEX            idx_status (status),
    INDEX            idx_last_commit (last_commit_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Commits Tabelle
CREATE TABLE commits
(
    id             INT PRIMARY KEY AUTO_INCREMENT,
    repository_id  INT         NOT NULL,
    branch_id      INT         NOT NULL,
    contributor_id INT         NOT NULL,
    commit_hash    VARCHAR(40) NOT NULL,
    message        TEXT,
    additions      INT       DEFAULT 0,
    deletions      INT       DEFAULT 0,
    files_changed  INT       DEFAULT 0,
    commit_date    DATETIME    NOT NULL,
    created_at     TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (repository_id) REFERENCES repositories (id) ON DELETE CASCADE,
    FOREIGN KEY (branch_id) REFERENCES branches (id) ON DELETE CASCADE,
    FOREIGN KEY (contributor_id) REFERENCES contributors (id),
    UNIQUE KEY unique_commit (repository_id, commit_hash),
    INDEX          idx_commit_date (commit_date),
    INDEX          idx_contributor (contributor_id),
    INDEX          idx_branch (branch_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Daily Statistics View
CREATE VIEW daily_statistics AS
SELECT
        DATE (c.commit_date) as date,
        r.name as repository_name,
        b.name as branch_name,
        cont.name as contributor_name,
        COUNT (c.id) as commit_count,
        SUM (c.additions) as total_additions,
        SUM (c.deletions) as total_deletions,
        SUM (c.files_changed) as total_files_changed
        FROM commits c
        JOIN repositories r ON c.repository_id = r.id
        JOIN branches b ON c.branch_id = b.id
        JOIN contributors cont ON c.contributor_id = cont.id
        WHERE r.is_active = TRUE AND b.is_tracked = TRUE
        GROUP BY DATE (c.commit_date), r.id, b.id, cont.id;