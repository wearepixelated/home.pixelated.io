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
    -- the day a planning week starts on ( 1 Monday .. 7 Sunday, as PHP's date('N') ); it runs seven days, so it ends the day before
    week_start_day TINYINT UNSIGNED NOT NULL DEFAULT 1,
    -- when each meal is eaten: a meal is past once its time has gone ( the planner dims it, Today marks it Done ). The roll never touches today or earlier.
    -- what this household needs from its recipes: the roll and "Suits us" use these unless told otherwise. Everything is vegan already.
    need_vegan       TINYINT(1) NOT NULL DEFAULT 1,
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
    -- what this person eats ( strictest first ) and avoids. A meal must suit everyone eating it: see Diet::combine().
    eats        ENUM('vegan','vegetarian','pescatarian','everything') NOT NULL DEFAULT 'vegan',
    need_gluten_free TINYINT(1) NOT NULL DEFAULT 0,
    need_garlic_free TINYINT(1) NOT NULL DEFAULT 0,
    need_allium_free TINYINT(1) NOT NULL DEFAULT 0,
    need_low_fodmap  TINYINT(1) NOT NULL DEFAULT 0,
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
    -- what a recipe is: animal ( the most permissive diet that can eat it ) and four flags. The flags are DERIVED, never typed: DERIVED, never typed: gluten_free and low_fodmap from diet,
    -- garlic_free from the ingredients. Set by Recipe::refreshFlags() on every save, and by the backfill in Part 4. Also: build_recipe_seed.py.
    animal      ENUM('vegan','vegetarian','pescatarian','meat') NOT NULL DEFAULT 'vegan',
    gluten_free TINYINT(1) NOT NULL DEFAULT 0,
    garlic_free TINYINT(1) NOT NULL DEFAULT 0,
    allium_free TINYINT(1) NOT NULL DEFAULT 0,
    low_fodmap  TINYINT(1) NOT NULL DEFAULT 0,
    image        VARCHAR(120) NULL,
    image_credit VARCHAR(300) NULL,
    image_source VARCHAR(300) NULL,
    prep_minutes SMALLINT UNSIGNED NULL,
    cook_minutes SMALLINT UNSIGNED NULL,
    tip          VARCHAR(240) NULL,
    source       VARCHAR(200) NULL,
    -- one dish made in more than one way ( plain, gluten free, low FODMAP ): each way is a full recipe of its own, and the others point at the plain one.
    -- One level only ( the plain one has no variant_of ). Deleting the plain one leaves the others standing alone. Also: Recipe::versions(), Recipe::dishes(), Part 4 below.
    variant_of   INT UNSIGNED NULL,
    method      TEXT NULL,
    active      TINYINT(1) NOT NULL DEFAULT 1,
    created     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY recipes_family (family_id, active),
    CONSTRAINT recipes_family_fk FOREIGN KEY (family_id) REFERENCES families (id),
    CONSTRAINT recipes_variant_fk FOREIGN KEY (variant_of) REFERENCES recipes (id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- An ingredient is named once per family. aisle groups the shopping list. staple = always in the cupboard,
-- so it is left off the list.
CREATE TABLE IF NOT EXISTS ingredients (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    family_id   INT UNSIGNED NOT NULL,
    name        VARCHAR(100) NOT NULL,
    aisle       VARCHAR(40)  NOT NULL DEFAULT 'Other',
    staple      TINYINT(1)   NOT NULL DEFAULT 0,
    -- a thing that cannot be used in part ( a tortilla, a bun ): a recipe always rounds it UP to a whole one. An onion can be a quarter.
    whole       TINYINT(1)   NOT NULL DEFAULT 0,
    -- the diet facts. Loaded from dev/SQL/data/ingredient_flags.json by build_recipe_seed.py, edited on /ingredients/diet. A person's presets select by these,
    -- and a recipe's flags are worked out from them ( refresh_flags.sql ). Also: Ingredient::FODMAP, ::ALLIUM, ::STATUS.
    gluten       TINYINT(1)    NOT NULL DEFAULT 0,
    fodmap       ENUM('low','moderate','high') NOT NULL DEFAULT 'low',   -- the level ABOVE fodmap_limit
    fodmap_limit DECIMAL(10,3) NULL,                                      -- per adult portion, up to this much is low FODMAP ( NULL: flagged at any amount )
    fodmap_unit  VARCHAR(12)   NOT NULL DEFAULT '',
    allium       ENUM('none','garlic','onion','other') NOT NULL DEFAULT 'none',   -- no garlic = garlic only; no alliums = all three
    flag_status  ENUM('draft','unsure','sourced','checked') NOT NULL DEFAULT 'draft', -- sourced: looked up, with a source in flag_note; checked: a person confirmed it, the seed never overwrites it
    flag_note    VARCHAR(240)  NULL,
    PRIMARY KEY (id),
    UNIQUE KEY ingredients_family_name (family_id, name),
    CONSTRAINT ingredients_family_fk FOREIGN KEY (family_id) REFERENCES families (id)
) ENGINE=InnoDB;

-- Other names for an ingredient ( "Fresh ginger", "Root ginger" for "Ginger" ): a name typed in a recipe, or imported, that is an alias becomes the
-- real ingredient, so there is one of each and no fuzzy matching. alias is lower case. Ingredient::findOrCreate() reads it; the list is in
-- dev/SQL/data/ingredient_aliases.json and build_recipe_seed.py writes it ( and merges any duplicate already stored ).
CREATE TABLE IF NOT EXISTS ingredient_aliases (
    family_id     INT UNSIGNED NOT NULL,
    alias         VARCHAR(100) NOT NULL,
    ingredient_id INT UNSIGNED NOT NULL,
    PRIMARY KEY (family_id, alias),
    KEY ingredient_aliases_ingredient (ingredient_id),
    CONSTRAINT ia_family_fk FOREIGN KEY (family_id) REFERENCES families (id),
    CONSTRAINT ia_ingredient_fk FOREIGN KEY (ingredient_id) REFERENCES ingredients (id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- How one ingredient can be dealt with for one diet: swapped for another ingredient ( or just a note ), or left out. Loaded from
-- dev/SQL/data/ingredient_fixes.json. A swap makes the amount quantity x ratio in swap_unit ( a clove of garlic -> 1 tsp garlic-infused oil ).
CREATE TABLE IF NOT EXISTS ingredient_fixes (
    id                 INT UNSIGNED NOT NULL AUTO_INCREMENT,
    family_id          INT UNSIGNED NOT NULL,
    ingredient_id      INT UNSIGNED NOT NULL,
    flag               ENUM('gluten','fodmap','garlic','allium') NOT NULL,
    kind               ENUM('swap','skip') NOT NULL,
    swap_ingredient_id INT UNSIGNED NULL,
    ratio              DECIMAL(8,3) NOT NULL DEFAULT 1,
    swap_unit          VARCHAR(12) NULL,
    note               VARCHAR(240) NULL,
    PRIMARY KEY (id),
    UNIQUE KEY ingredient_fixes_flag (ingredient_id, flag),
    CONSTRAINT if_family_fk FOREIGN KEY (family_id) REFERENCES families (id),
    CONSTRAINT if_ingredient_fk FOREIGN KEY (ingredient_id) REFERENCES ingredients (id) ON DELETE CASCADE,
    CONSTRAINT if_swap_fk FOREIGN KEY (swap_ingredient_id) REFERENCES ingredients (id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- What one of a unit of an ingredient weighs, in grams ( a tin of chickpeas drained, a medium red pepper, a tablespoon of soy sauce ), so an amount in tins or
-- "each" can be compared with a FODMAP limit given in grams. unit is as in recipe_ingredients.unit ( '' is "each" ). Typical supermarket sizes, estimates.
-- Loaded from dev/SQL/data/ingredient_weights.json. Read by Person::avoidRowsFor() and Units::grams().
CREATE TABLE IF NOT EXISTS ingredient_weights (
    ingredient_id INT UNSIGNED NOT NULL,
    unit          VARCHAR(12) NOT NULL DEFAULT '',
    grams         DECIMAL(8,2) NOT NULL,
    PRIMARY KEY (ingredient_id, unit),
    CONSTRAINT iw_ingredient_fk FOREIGN KEY (ingredient_id) REFERENCES ingredients (id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Specific ingredients a person avoids ( an allergy or a dislike ), chosen from the ingredients. A recipe containing one does not suit
-- that person, so it does not suit any meal they are eating.
CREATE TABLE IF NOT EXISTS person_avoids (
    person_id     INT UNSIGNED NOT NULL,
    ingredient_id INT UNSIGNED NOT NULL,
    -- an allowance: "can have up to this much" ( per adult portion ). NULL: the ingredient's own FODMAP limit, or none. To allow all of it, remove the row.
    max_quantity  DECIMAL(10,3) NULL,
    max_unit      VARCHAR(12) NOT NULL DEFAULT '',
    -- why it is here: picked by hand ( manual ), or put here by a diet button. The fodmap kinds are dose based: only an amount over the allowance counts. The others
    -- count at any amount. Pressing a button adds or takes away only its own reason; the row goes when none is left. Also: DietPresets::REASONS.
    reasons       SET('manual','gluten','garlic','allium','fodmap','fodmap_mod') NOT NULL DEFAULT 'manual',
    PRIMARY KEY (person_id, ingredient_id),
    KEY person_avoids_ingredient (ingredient_id),
    CONSTRAINT pa_person_fk FOREIGN KEY (person_id) REFERENCES people (id) ON DELETE CASCADE,
    CONSTRAINT pa_ingredient_fk FOREIGN KEY (ingredient_id) REFERENCES ingredients (id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- quantity is for ONE adult portion, in unit ( g, kg, ml, l, or a count word: each, tin, bunch ... ).
CREATE TABLE IF NOT EXISTS recipe_ingredients (
    recipe_id     INT UNSIGNED NOT NULL,
    ingredient_id INT UNSIGNED NOT NULL,
    quantity      DECIMAL(10,3) NOT NULL DEFAULT 0,
    unit          VARCHAR(12) NOT NULL DEFAULT '',
    essential     TINYINT(1) NOT NULL DEFAULT 0,   -- this recipe can not do without it: it is never skipped or swapped ( onion in an onion bhaji )
    PRIMARY KEY (recipe_id, ingredient_id),
    KEY recipe_ingredients_ingredient (ingredient_id),
    CONSTRAINT ri_recipe_fk FOREIGN KEY (recipe_id) REFERENCES recipes (id) ON DELETE CASCADE,
    CONSTRAINT ri_ingredient_fk FOREIGN KEY (ingredient_id) REFERENCES ingredients (id)
) ENGINE=InnoDB;

-- A recipe's photos. position 1 is the main one. The main photo is ALSO copied onto recipes.image / image_credit / image_source,
-- so lists, the planner and Today need no join: RecipeImage::syncCover() keeps that copy in step on every change.
-- file is a name in public/assets/media/recipes/ ( fetched, committed ) or an "up-..." name in public/assets/media/images/recipes/ ( uploaded, git ignored ): see RecipePhoto::url().
-- Also: Part 4 backfill below, dev/bin/build_recipe_seed.py ( writes the fetched ones ).
CREATE TABLE IF NOT EXISTS recipe_images (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    family_id   INT UNSIGNED NOT NULL,
    recipe_id   INT UNSIGNED NOT NULL,
    file        VARCHAR(120) NOT NULL,
    credit      VARCHAR(300) NOT NULL DEFAULT '',
    source      VARCHAR(300) NULL,
    position    SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    created     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY recipe_images_recipe (recipe_id, position),
    CONSTRAINT ri_img_recipe_fk FOREIGN KEY (recipe_id) REFERENCES recipes (id) ON DELETE CASCADE,
    CONSTRAINT ri_img_family_fk FOREIGN KEY (family_id) REFERENCES families (id)
) ENGINE=InnoDB;

-- A week's EXTRA requirements, on top of what the people eating each meal need: "this week is also low FODMAP", "this week everyone eats vegan".
-- No row means no extra. The roll and the meal picker for any day in the week use it. A week is named by its Monday.
CREATE TABLE IF NOT EXISTS plan_weeks (
    family_id        INT UNSIGNED NOT NULL,
    week_start       DATE NOT NULL,
    eats             ENUM('vegan','vegetarian','pescatarian','everything') NOT NULL DEFAULT 'everything',
    need_gluten_free TINYINT(1) NOT NULL DEFAULT 0,
    need_garlic_free TINYINT(1) NOT NULL DEFAULT 0,
    need_allium_free TINYINT(1) NOT NULL DEFAULT 0,
    need_low_fodmap  TINYINT(1) NOT NULL DEFAULT 0,
    PRIMARY KEY (family_id, week_start),
    CONSTRAINT plan_weeks_family_fk FOREIGN KEY (family_id) REFERENCES families (id)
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

-- A plate: a named set meal made of parts ( fish fingers, beetroot slices, cheese, blueberries ). A part is an ingredient with an amount ( for one adult
-- serving ) and a role; there is no separate "part" table, the ingredient IS the part. audience says who it is for ( child, adult, any ); a person is given
-- plates by people.plates. Also: Plate::AUDIENCES, Plate::ROLES.
CREATE TABLE IF NOT EXISTS plates (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    family_id   INT UNSIGNED NOT NULL,
    name        VARCHAR(80)  NOT NULL,
    audience    ENUM('child','adult','any') NOT NULL DEFAULT 'child',
    -- the most permissive diet that can eat it, the same words as recipes.animal ( Diet::ANIMAL ): a fish plate is never given to a vegan
    animal      ENUM('vegan','vegetarian','pescatarian','meat') NOT NULL DEFAULT 'vegan',
    favourite   TINYINT(1)   NOT NULL DEFAULT 0,
    active      TINYINT(1)   NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    KEY plates_family (family_id),
    CONSTRAINT plates_family_fk FOREIGN KEY (family_id) REFERENCES families (id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS plate_parts (
    plate_id      INT UNSIGNED NOT NULL,
    ingredient_id INT UNSIGNED NOT NULL,
    quantity      DECIMAL(10,3) NOT NULL DEFAULT 0,
    unit          VARCHAR(12) NOT NULL DEFAULT '',
    role          ENUM('main','side','veg','fruit','afters') NOT NULL DEFAULT 'main',
    PRIMARY KEY (plate_id, ingredient_id),
    KEY plate_parts_ingredient (ingredient_id),
    CONSTRAINT pp_plate_fk FOREIGN KEY (plate_id) REFERENCES plates (id) ON DELETE CASCADE,
    CONSTRAINT pp_ingredient_fk FOREIGN KEY (ingredient_id) REFERENCES ingredients (id)
) ENGINE=InnoDB;

-- The plate a person has for one planned meal ( the child line under the family meal ). plate_id NULL: they share the family meal.
-- locked: chosen by hand, so a roll leaves it alone. Goes with its meal_plan row ( cascade ), so clearing a meal clears its plates.
CREATE TABLE IF NOT EXISTS meal_plan_plates (
    meal_plan_id INT UNSIGNED NOT NULL,
    person_id    INT UNSIGNED NOT NULL,
    family_id    INT UNSIGNED NOT NULL,
    plate_id     INT UNSIGNED NULL,
    locked       TINYINT(1) NOT NULL DEFAULT 0,
    PRIMARY KEY (meal_plan_id, person_id),
    KEY mpp_family (family_id),
    KEY mpp_plate (plate_id),
    CONSTRAINT mpp_meal_fk FOREIGN KEY (meal_plan_id) REFERENCES meal_plan (id) ON DELETE CASCADE,
    CONSTRAINT mpp_person_fk FOREIGN KEY (person_id) REFERENCES people (id) ON DELETE CASCADE,
    CONSTRAINT mpp_family_fk FOREIGN KEY (family_id) REFERENCES families (id),
    CONSTRAINT mpp_plate_fk FOREIGN KEY (plate_id) REFERENCES plates (id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- A shop: one trip's list and the days it covers. One is open at a time ( the list you are using ); finishing it closes it,
-- carries what was not bought to the next one, and keeps the old one as history.
CREATE TABLE IF NOT EXISTS shops (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    family_id   INT UNSIGNED NOT NULL,
    date_from   DATE NULL,
    date_to     DATE NULL,
    status      ENUM('open','done') NOT NULL DEFAULT 'open',
    -- a fingerprint of the planned meals ( and who eats them ) in date_from..date_to when the list was built: when it differs, the list is out of date
    plan_hash   CHAR(32) NULL,
    created     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    completed   DATETIME NULL,
    PRIMARY KEY (id),
    KEY shops_family_status (family_id, status),
    CONSTRAINT shops_family_fk FOREIGN KEY (family_id) REFERENCES families (id)
) ENGINE=InnoDB;

-- The shopping list: rows built from the plan ( source 'plan' ) and one-off extras ( 'manual' ).
-- A rebuild replaces the 'plan' rows and keeps a tick on a row that comes back the same.
CREATE TABLE IF NOT EXISTS shopping_items (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    family_id     INT UNSIGNED NOT NULL,
    shop_id       INT UNSIGNED NULL,
    ingredient_id INT UNSIGNED NULL,
    name          VARCHAR(100) NOT NULL,
    quantity      DECIMAL(10,3) NOT NULL DEFAULT 0,
    unit          VARCHAR(12) NOT NULL DEFAULT '',
    aisle         VARCHAR(40) NOT NULL DEFAULT 'Other',
    source        ENUM('plan','manual') NOT NULL DEFAULT 'manual',
    ticked        TINYINT(1) NOT NULL DEFAULT 0,
    -- already in the cupboard: not bought this time, and not counted as left to get. ( "Always have it" is ingredients.staple. )
    have          TINYINT(1) NOT NULL DEFAULT 0,
    created       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY shopping_family (family_id, ticked),
    KEY shopping_shop (shop_id),
    CONSTRAINT shopping_family_fk FOREIGN KEY (family_id) REFERENCES families (id),
    CONSTRAINT shopping_shop_fk FOREIGN KEY (shop_id) REFERENCES shops (id) ON DELETE CASCADE,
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
-- diet facts on ingredients, an allowance on person_avoids, essential on recipe lines ( the tables above say what each is )
ALTER TABLE ingredients ADD COLUMN IF NOT EXISTS gluten TINYINT(1) NOT NULL DEFAULT 0 AFTER whole;
ALTER TABLE ingredients ADD COLUMN IF NOT EXISTS fodmap ENUM('low','moderate','high') NOT NULL DEFAULT 'low' AFTER gluten;
ALTER TABLE ingredients ADD COLUMN IF NOT EXISTS fodmap_limit DECIMAL(10,3) NULL AFTER fodmap;
ALTER TABLE ingredients ADD COLUMN IF NOT EXISTS fodmap_unit VARCHAR(12) NOT NULL DEFAULT '' AFTER fodmap_limit;
ALTER TABLE ingredients ADD COLUMN IF NOT EXISTS allium ENUM('none','garlic','onion','other') NOT NULL DEFAULT 'none' AFTER fodmap_unit;
ALTER TABLE ingredients ADD COLUMN IF NOT EXISTS flag_status ENUM('draft','unsure','sourced','checked') NOT NULL DEFAULT 'draft' AFTER allium;
ALTER TABLE ingredients MODIFY COLUMN flag_status ENUM('draft','unsure','sourced','checked') NOT NULL DEFAULT 'draft';
ALTER TABLE ingredients ADD COLUMN IF NOT EXISTS flag_note VARCHAR(240) NULL AFTER flag_status;
ALTER TABLE person_avoids ADD COLUMN IF NOT EXISTS max_quantity DECIMAL(10,3) NULL AFTER ingredient_id;
ALTER TABLE person_avoids ADD COLUMN IF NOT EXISTS max_unit VARCHAR(12) NOT NULL DEFAULT '' AFTER max_quantity;
ALTER TABLE person_avoids ADD COLUMN IF NOT EXISTS reasons SET('manual','gluten','garlic','allium','fodmap','fodmap_mod') NOT NULL DEFAULT 'manual' AFTER max_unit;
ALTER TABLE recipe_ingredients ADD COLUMN IF NOT EXISTS essential TINYINT(1) NOT NULL DEFAULT 0 AFTER unit;
-- a dish made in more than one way: see the recipes table above
ALTER TABLE recipes ADD COLUMN IF NOT EXISTS variant_of INT UNSIGNED NULL AFTER source;
ALTER TABLE recipes ADD CONSTRAINT recipes_variant_fk FOREIGN KEY IF NOT EXISTS (variant_of) REFERENCES recipes (id) ON DELETE SET NULL;
-- plates: a person who is given plates ( see the plates table ), and how often the roll may serve the same plate in a week ( spread out, not the same every day )
ALTER TABLE plates ADD COLUMN IF NOT EXISTS animal ENUM('vegan','vegetarian','pescatarian','meat') NOT NULL DEFAULT 'vegan' AFTER audience;
ALTER TABLE people ADD COLUMN IF NOT EXISTS plates TINYINT(1) NOT NULL DEFAULT 0 AFTER active;
ALTER TABLE families ADD COLUMN IF NOT EXISTS plate_max_per_week TINYINT UNSIGNED NOT NULL DEFAULT 2 AFTER repeat_gap;
ALTER TABLE families ADD COLUMN IF NOT EXISTS week_start_day TINYINT UNSIGNED NOT NULL DEFAULT 1 AFTER repeat_gap;
ALTER TABLE families ADD COLUMN IF NOT EXISTS lunch_time TIME NOT NULL DEFAULT '12:00:00' AFTER repeat_gap;
ALTER TABLE families ADD COLUMN IF NOT EXISTS dinner_time TIME NOT NULL DEFAULT '17:00:00' AFTER lunch_time;
ALTER TABLE recipes ADD COLUMN IF NOT EXISTS animal ENUM('vegan','vegetarian','pescatarian','meat') NOT NULL DEFAULT 'vegan' AFTER favourite;
ALTER TABLE recipes ADD COLUMN IF NOT EXISTS gluten_free TINYINT(1) NOT NULL DEFAULT 0 AFTER animal;
ALTER TABLE recipes ADD COLUMN IF NOT EXISTS garlic_free TINYINT(1) NOT NULL DEFAULT 0 AFTER gluten_free;
ALTER TABLE recipes ADD COLUMN IF NOT EXISTS allium_free TINYINT(1) NOT NULL DEFAULT 0 AFTER garlic_free;
ALTER TABLE recipes ADD COLUMN IF NOT EXISTS low_fodmap TINYINT(1) NOT NULL DEFAULT 0 AFTER allium_free;
-- ( the derived flags are filled in by dev/SQL/refresh_flags.sql, which bring-up-dev.sh runs after this file )
ALTER TABLE people ADD COLUMN IF NOT EXISTS eats ENUM('vegan','vegetarian','pescatarian','everything') NOT NULL DEFAULT 'vegan' AFTER photo;
ALTER TABLE people ADD COLUMN IF NOT EXISTS need_gluten_free TINYINT(1) NOT NULL DEFAULT 0 AFTER eats;
ALTER TABLE people ADD COLUMN IF NOT EXISTS need_garlic_free TINYINT(1) NOT NULL DEFAULT 0 AFTER need_gluten_free;
ALTER TABLE people ADD COLUMN IF NOT EXISTS need_allium_free TINYINT(1) NOT NULL DEFAULT 0 AFTER need_garlic_free;
ALTER TABLE people ADD COLUMN IF NOT EXISTS need_low_fodmap TINYINT(1) NOT NULL DEFAULT 0 AFTER need_allium_free;
ALTER TABLE plan_weeks ADD COLUMN IF NOT EXISTS eats ENUM('vegan','vegetarian','pescatarian','everything') NOT NULL DEFAULT 'everything' AFTER week_start;
ALTER TABLE plan_weeks ADD COLUMN IF NOT EXISTS need_allium_free TINYINT(1) NOT NULL DEFAULT 0 AFTER need_garlic_free;
ALTER TABLE shopping_items ADD COLUMN IF NOT EXISTS shop_id INT UNSIGNED NULL AFTER family_id;
ALTER TABLE shopping_items ADD COLUMN IF NOT EXISTS have TINYINT(1) NOT NULL DEFAULT 0 AFTER ticked;
-- every family has an open shop, and every item belongs to one ( safe to re-run )
INSERT INTO shops (family_id) SELECT f.id FROM families f WHERE NOT EXISTS (SELECT 1 FROM shops s WHERE s.family_id = f.id AND s.status = 'open');
UPDATE shopping_items si SET si.shop_id = (SELECT s.id FROM shops s WHERE s.family_id = si.family_id AND s.status = 'open' LIMIT 1) WHERE si.shop_id IS NULL;
ALTER TABLE shops ADD COLUMN IF NOT EXISTS plan_hash CHAR(32) NULL AFTER status;
ALTER TABLE ingredients ADD COLUMN IF NOT EXISTS whole TINYINT(1) NOT NULL DEFAULT 0 AFTER staple;
-- a person's picture: a file name in public/assets/media/images/people/ ( see PersonPhoto )
ALTER TABLE people ADD COLUMN IF NOT EXISTS photo VARCHAR(80) NULL AFTER hue;
-- every photo a recipe already has becomes its first recipe_images row ( safe to re-run: a recipe with any row is skipped )
INSERT INTO recipe_images (family_id, recipe_id, file, credit, source, position)
SELECT r.family_id, r.id, r.image, COALESCE(r.image_credit, ''), r.image_source, 1 FROM recipes r
WHERE r.image IS NOT NULL AND NOT EXISTS (SELECT 1 FROM recipe_images i WHERE i.recipe_id = r.id);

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

-- What each person eats applies to a NEW database only ( INSERT IGNORE never changes a row that is there ): edit people on the People page.
INSERT IGNORE INTO people (id, family_id, user_id, name, kind, serving, hue, eats, need_gluten_free, need_garlic_free, need_allium_free, need_low_fodmap) VALUES
    (1, 1, 1,    'Scott',  'adult', 1.00, 'teal', 'vegan',       0, 0, 0, 0),
    (2, 1, 2,    'Holly',  'adult', 1.00, 'rose', 'vegan',       1, 1, 1, 1),   -- gluten free, no garlic, no alliums, low FODMAP
    (3, 1, NULL, 'Bonnie', 'child', 0.50, 'sun',  'pescatarian', 0, 0, 0, 0);
