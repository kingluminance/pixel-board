-- 한 칸씩: 다같이 그리는 픽셀 낙서판
-- phpMyAdmin → SQL 탭에 그대로 붙여넣고 실행

SET NAMES utf8mb4;

DROP TABLE IF EXISTS votes;
DROP TABLE IF EXISTS pixels;
DROP TABLE IF EXISTS rounds;
DROP TABLE IF EXISTS topics;
DROP TABLE IF EXISTS users;

CREATE TABLE users (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    username       VARCHAR(20)  NOT NULL UNIQUE,
    password_hash  VARCHAR(255) NOT NULL,
    nickname       VARCHAR(12)  NOT NULL,
    avatar         VARCHAR(100) NULL,
    last_placed_at DATETIME     NULL,
    created_at     DATETIME     NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE topics (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    title        VARCHAR(30) NOT NULL UNIQUE,
    suggested_by INT NULL,
    used_at      DATETIME NULL,
    created_at   DATETIME NOT NULL,
    FOREIGN KEY (suggested_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE rounds (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    topic_id   INT NOT NULL,
    started_at DATETIME NOT NULL,
    ends_at    DATETIME NOT NULL,
    ended_at   DATETIME NULL,
    end_reason VARCHAR(10) NULL,          -- 'time' 또는 'vote'
    FOREIGN KEY (topic_id) REFERENCES topics(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE pixels (
    id        INT AUTO_INCREMENT PRIMARY KEY,
    round_id  INT NOT NULL,
    user_id   INT NOT NULL,
    x         TINYINT UNSIGNED NOT NULL,
    y         TINYINT UNSIGNED NOT NULL,
    color     TINYINT UNSIGNED NOT NULL,
    placed_at DATETIME NOT NULL,
    INDEX idx_round (round_id, id),
    INDEX idx_user (user_id),
    FOREIGN KEY (round_id) REFERENCES rounds(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id)  REFERENCES users(id)  ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE votes (
    round_id INT NOT NULL,
    user_id  INT NOT NULL,
    PRIMARY KEY (round_id, user_id),
    FOREIGN KEY (round_id) REFERENCES rounds(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id)  REFERENCES users(id)  ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 기본 주제 (사용자 제안이 없으면 여기서 무작위로 뽑힘)
INSERT INTO topics (title, created_at) VALUES
('고양이', NOW()), ('눈사람', NOW()), ('학식 한 상', NOW()), ('곰돌이', NOW()),
('크리스마스 트리', NOW()), ('바다', NOW()), ('우주선', NOW()), ('버섯', NOW()),
('라면', NOW()), ('공룡', NOW()), ('무지개', NOW()), ('해골', NOW()),
('딸기', NOW()), ('펭귄', NOW()), ('집', NOW()), ('하트', NOW()),
('로봇', NOW()), ('선인장', NOW()), ('햄버거', NOW()), ('유령', NOW()),
('강아지', NOW()), ('밤하늘', NOW()), ('물고기', NOW()), ('기말고사', NOW()),
('춘천 닭갈비', NOW()), ('커피 한 잔', NOW()), ('개구리', NOW()), ('왕관', NOW()),
('토끼', NOW()), ('노트북', NOW());
