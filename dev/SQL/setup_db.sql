-- home.pixelated.io : family, recipes, meal planner and shopping.
-- MariaDB. Safe to re-run: every table is CREATE TABLE IF NOT EXISTS and the seed rows are INSERT IGNORE.
--
--   mysql -u <admin user> -p < dev/SQL/setup_db.sql
--
-- Then create the app's own user with its own password ( not stored here ) and put it in .env :
--   CREATE USER IF NOT EXISTS 'home'@'localhost' IDENTIFIED BY '<password>';
--   GRANT SELECT, INSERT, UPDATE, DELETE ON home_pixelated_io.* TO 'home'@'localhost';
--
-- Scott ( scott@pixelated.io, admin ) is seeded with NO usable password. Set it with: php dev/set_password.php
-- and run the UPDATE it prints.

CREATE DATABASE IF NOT EXISTS home_pixelated_io CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE home_pixelated_io;

-- ---------------------------------------------------------------------------------------------
-- Part 1. The family and the logins
-- ---------------------------------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS families (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name        VARCHAR(80)  NOT NULL,
    -- how many recent days the roll avoids repeating a recipe over
    repeat_gap  TINYINT UNSIGNED NOT NULL DEFAULT 7,
    -- when each meal is eaten: a meal is past once its time has gone ( the planner dims it, Today marks it Done ). The roll never touches today or earlier.
    -- what this household needs from its recipes: the roll and "Suits us" use these unless told otherwise. Everything is vegan already.
    need_gluten_free TINYINT(1) NOT NULL DEFAULT 1,
    need_garlic_free TINYINT(1) NOT NULL DEFAULT 1,
    need_low_fodmap  TINYINT(1) NOT NULL DEFAULT 0,
    lunch_time  TIME NOT NULL DEFAULT '12:00:00',
    dinner_time TIME NOT NULL DEFAULT '17:00:00',
    created     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id)
) ENGINE=InnoDB;

-- A login. Two tiers only: admin ( manages users and the family ) and user ( everything else ).
CREATE TABLE IF NOT EXISTS users (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    family_id   INT UNSIGNED NOT NULL,
    firstname   VARCHAR(60)  NOT NULL,
    lastname    VARCHAR(60)  NOT NULL DEFAULT '',
    email       VARCHAR(190) NOT NULL,
    password    VARCHAR(255) NOT NULL,
    role        ENUM('admin','user') NOT NULL DEFAULT 'user',
    active      TINYINT(1)   NOT NULL DEFAULT 1,
    session_id  VARCHAR(128) NULL,
    last_login  DATETIME NULL,
    registered  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY users_email_unique (email),
    KEY users_family (family_id),
    CONSTRAINT users_family_fk FOREIGN KEY (family_id) REFERENCES families (id)
) ENGINE=InnoDB;

-- A person who eats. Not the same as a login: the child has no login. serving is a share of one adult
-- ( adult 1.00, child 0.50 ) and is what scales a recipe and so the shopping list. hue colours them everywhere.
CREATE TABLE IF NOT EXISTS people (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    family_id   INT UNSIGNED NOT NULL,
    user_id     INT UNSIGNED NULL,
    name        VARCHAR(60)  NOT NULL,
    kind        ENUM('adult','child') NOT NULL DEFAULT 'adult',
    serving     DECIMAL(4,2) NOT NULL DEFAULT 1.00,
    hue         ENUM('rose','teal','sun','sage','plum') NOT NULL DEFAULT 'sage',
    photo       VARCHAR(80)  NULL,
    active      TINYINT(1)   NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    KEY people_family (family_id),
    CONSTRAINT people_family_fk FOREIGN KEY (family_id) REFERENCES families (id),
    CONSTRAINT people_user_fk FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Someone not eating: a fast, a trip. A date range and the meals missed.
CREATE TABLE IF NOT EXISTS absences (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    person_id   INT UNSIGNED NOT NULL,
    start_date  DATE NOT NULL,
    end_date    DATE NOT NULL,
    slot        ENUM('both','lunch','dinner') NOT NULL DEFAULT 'both',
    note        VARCHAR(120) NOT NULL DEFAULT '',
    PRIMARY KEY (id),
    KEY absences_person_dates (person_id, start_date, end_date),
    CONSTRAINT absences_person_fk FOREIGN KEY (person_id) REFERENCES people (id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------------------------------
-- Part 2. Recipes, ingredients, the plan and the shopping list
-- ---------------------------------------------------------------------------------------------

-- meal says which slots the roll may put it in. diet is how strict the recipe is ( each tier also meets the ones before it ):
-- vegan, vegan_gf ( vegan and gluten free ), vegan_gf_fodmap ( vegan, gluten free, low FODMAP and no garlic or onion ).
-- favourite makes the roll pick it more often.
CREATE TABLE IF NOT EXISTS recipes (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    family_id   INT UNSIGNED NOT NULL,
    name        VARCHAR(120) NOT NULL,
    meal        ENUM('lunch','dinner','both') NOT NULL DEFAULT 'dinner',
    diet        ENUM('vegan','vegan_gf','vegan_gf_fodmap') NOT NULL DEFAULT 'vegan',
    favourite   TINYINT(1) NOT NULL DEFAULT 0,
    -- what a recipe is, as three independent facts ( every recipe is vegan ). DERIVED, never typed: gluten_free and low_fodmap from diet,
    -- garlic_free from the ingredients. Set by Recipe::refreshFlags() on every save, and by the backfill in Part 4. Also: build_recipe_seed.py.
    gluten_free TINYINT(1) NOT NULL DEFAULT 0,
    garlic_free TINYINT(1) NOT NULL DEFAULT 0,
    low_fodmap  TINYINT(1) NOT NULL DEFAULT 0,
    image        VARCHAR(120) NULL,
    image_credit VARCHAR(300) NULL,
    image_source VARCHAR(300) NULL,
    prep_minutes SMALLINT UNSIGNED NULL,
    cook_minutes SMALLINT UNSIGNED NULL,
    tip          VARCHAR(240) NULL,
    source       VARCHAR(200) NULL,
    method      TEXT NULL,
    active      TINYINT(1) NOT NULL DEFAULT 1,
    created     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY recipes_family (family_id, active),
    CONSTRAINT recipes_family_fk FOREIGN KEY (family_id) REFERENCES families (id)
) ENGINE=InnoDB;

-- An ingredient is named once per family. aisle groups the shopping list. staple = always in the cupboard,
-- so it is left off the list.
CREATE TABLE IF NOT EXISTS ingredients (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    family_id   INT UNSIGNED NOT NULL,
    name        VARCHAR(100) NOT NULL,
    aisle       VARCHAR(40)  NOT NULL DEFAULT 'Other',
    staple      TINYINT(1)   NOT NULL DEFAULT 0,
    PRIMARY KEY (id),
    UNIQUE KEY ingredients_family_name (family_id, name),
    CONSTRAINT ingredients_family_fk FOREIGN KEY (family_id) REFERENCES families (id)
) ENGINE=InnoDB;

-- quantity is for ONE adult portion, in unit ( g, kg, ml, l, or a count word: each, tin, bunch ... ).
CREATE TABLE IF NOT EXISTS recipe_ingredients (
    recipe_id     INT UNSIGNED NOT NULL,
    ingredient_id INT UNSIGNED NOT NULL,
    quantity      DECIMAL(10,3) NOT NULL DEFAULT 0,
    unit          VARCHAR(12) NOT NULL DEFAULT '',
    PRIMARY KEY (recipe_id, ingredient_id),
    KEY recipe_ingredients_ingredient (ingredient_id),
    CONSTRAINT ri_recipe_fk FOREIGN KEY (recipe_id) REFERENCES recipes (id) ON DELETE CASCADE,
    CONSTRAINT ri_ingredient_fk FOREIGN KEY (ingredient_id) REFERENCES ingredients (id)
) ENGINE=InnoDB;

-- Two slots a day. locked keeps a meal through the next roll.
CREATE TABLE IF NOT EXISTS meal_plan (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    family_id   INT UNSIGNED NOT NULL,
    plan_date   DATE NOT NULL,
    slot        ENUM('lunch','dinner') NOT NULL,
    recipe_id   INT UNSIGNED NULL,
    locked      TINYINT(1) NOT NULL DEFAULT 0,
    PRIMARY KEY (id),
    UNIQUE KEY meal_plan_slot (family_id, plan_date, slot),
    KEY meal_plan_recipe (recipe_id),
    CONSTRAINT meal_plan_family_fk FOREIGN KEY (family_id) REFERENCES families (id),
    CONSTRAINT meal_plan_recipe_fk FOREIGN KEY (recipe_id) REFERENCES recipes (id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- The shopping list: rows built from the plan ( source 'plan' ) and one-off extras ( 'manual' ).
-- A rebuild replaces the 'plan' rows and keeps a tick on a row that comes back the same.
CREATE TABLE IF NOT EXISTS shopping_items (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    family_id     INT UNSIGNED NOT NULL,
    ingredient_id INT UNSIGNED NULL,
    name          VARCHAR(100) NOT NULL,
    quantity      DECIMAL(10,3) NOT NULL DEFAULT 0,
    unit          VARCHAR(12) NOT NULL DEFAULT '',
    aisle         VARCHAR(40) NOT NULL DEFAULT 'Other',
    source        ENUM('plan','manual') NOT NULL DEFAULT 'manual',
    ticked        TINYINT(1) NOT NULL DEFAULT 0,
    created       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY shopping_family (family_id, ticked),
    CONSTRAINT shopping_family_fk FOREIGN KEY (family_id) REFERENCES families (id),
    CONSTRAINT shopping_ingredient_fk FOREIGN KEY (ingredient_id) REFERENCES ingredients (id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------------------------------
-- Part 4. Upgrades for a database made by an earlier version of this file ( safe to re-run )
-- ---------------------------------------------------------------------------------------------

ALTER TABLE recipes ADD COLUMN IF NOT EXISTS diet ENUM('vegan','vegan_gf','vegan_gf_fodmap') NOT NULL DEFAULT 'vegan' AFTER meal;
ALTER TABLE recipes ADD COLUMN IF NOT EXISTS favourite TINYINT(1) NOT NULL DEFAULT 0 AFTER diet;
-- a photo: image is a file in public/assets/media/recipes/, credit and source are shown beside it ( its licence needs the credit )
ALTER TABLE recipes ADD COLUMN IF NOT EXISTS image VARCHAR(120) NULL AFTER favourite;
ALTER TABLE recipes ADD COLUMN IF NOT EXISTS image_credit VARCHAR(300) NULL AFTER image;
ALTER TABLE recipes ADD COLUMN IF NOT EXISTS image_source VARCHAR(300) NULL AFTER image_credit;
-- times and a tip. method is TEXT with ONE STEP PER LINE ( older rows hold a paragraph, the app splits those into sentences ).
-- source says where a recipe came from ( a book and page, a link ): free text, shown on the recipe.
ALTER TABLE recipes ADD COLUMN IF NOT EXISTS prep_minutes SMALLINT UNSIGNED NULL AFTER image_source;
ALTER TABLE recipes ADD COLUMN IF NOT EXISTS cook_minutes SMALLINT UNSIGNED NULL AFTER prep_minutes;
ALTER TABLE recipes ADD COLUMN IF NOT EXISTS tip VARCHAR(240) NULL AFTER cook_minutes;
ALTER TABLE recipes ADD COLUMN IF NOT EXISTS source VARCHAR(200) NULL AFTER tip;
ALTER TABLE families ADD COLUMN IF NOT EXISTS lunch_time TIME NOT NULL DEFAULT '12:00:00' AFTER repeat_gap;
ALTER TABLE families ADD COLUMN IF NOT EXISTS dinner_time TIME NOT NULL DEFAULT '17:00:00' AFTER lunch_time;
ALTER TABLE families ADD COLUMN IF NOT EXISTS need_gluten_free TINYINT(1) NOT NULL DEFAULT 1 AFTER repeat_gap;
ALTER TABLE families ADD COLUMN IF NOT EXISTS need_garlic_free TINYINT(1) NOT NULL DEFAULT 1 AFTER need_gluten_free;
ALTER TABLE families ADD COLUMN IF NOT EXISTS need_low_fodmap TINYINT(1) NOT NULL DEFAULT 0 AFTER need_garlic_free;
ALTER TABLE recipes ADD COLUMN IF NOT EXISTS gluten_free TINYINT(1) NOT NULL DEFAULT 0 AFTER favourite;
ALTER TABLE recipes ADD COLUMN IF NOT EXISTS garlic_free TINYINT(1) NOT NULL DEFAULT 0 AFTER gluten_free;
ALTER TABLE recipes ADD COLUMN IF NOT EXISTS low_fodmap TINYINT(1) NOT NULL DEFAULT 0 AFTER garlic_free;
-- backfill the derived flags for every recipe ( safe to re-run ). Also: Recipe::flagsFor() is the same rule in PHP.
UPDATE recipes SET gluten_free = (diet IN ('vegan_gf', 'vegan_gf_fodmap')), low_fodmap = (diet = 'vegan_gf_fodmap');
UPDATE recipes r SET r.garlic_free = NOT EXISTS (SELECT 1 FROM recipe_ingredients ri JOIN ingredients i ON i.id = ri.ingredient_id
                                                 WHERE ri.recipe_id = r.id AND i.name LIKE '%garlic%' AND i.name NOT LIKE '%infused%');
-- a person's picture: a file name in public/assets/media/images/people/ ( see PersonPhoto )
ALTER TABLE people ADD COLUMN IF NOT EXISTS photo VARCHAR(80) NULL AFTER hue;

-- ---------------------------------------------------------------------------------------------
-- Part 3. Seed: the family, its first admin and the three people
-- ---------------------------------------------------------------------------------------------

INSERT IGNORE INTO families (id, name) VALUES (1, 'Alexander');

-- '!' is not a valid password hash, so nobody can sign in as this user until php dev/set_password.php
-- prints an UPDATE with a real one and you run it.
INSERT IGNORE INTO users (id, family_id, firstname, lastname, email, password, role)
VALUES (1, 1, 'Scott', 'Alexander', 'scott@pixelated.io', '!', 'admin');

-- Holly ( admin ). The value is a bcrypt hash of the password she was given, change it from her Profile page.
INSERT IGNORE INTO users (id, family_id, firstname, lastname, email, password, role)
VALUES (2, 1, 'Holly', 'Partridge', 'holly@hollyp.co.uk', '$2y$12$hA96GppDV5.ziDsoXOXv7eDoT1SJyFzgs2oC6VqZiyWmli509SoIa', 'admin');

INSERT IGNORE INTO people (id, family_id, user_id, name, kind, serving, hue) VALUES
    (1, 1, 1,    'Scott',  'adult', 1.00, 'teal'),
    (2, 1, 2,    'Holly',  'adult', 1.00, 'rose'),
    (3, 1, NULL, 'Bonnie', 'child', 0.50, 'sun');
