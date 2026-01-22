<?php
/**
 * Database håndtering for Blodspor Trening
 */

if (!defined('ABSPATH')) {
    exit;
}

class Blodspor_Database {
    
    /**
     * Sjekk om tabellene eksisterer
     */
    public static function tables_exist() {
        global $wpdb;
        $required = array(
            $wpdb->prefix . 'dogs',
            $wpdb->prefix . 'trails',
            $wpdb->prefix . 'trail_points',
            $wpdb->prefix . 'training_sessions',
            $wpdb->prefix . 'gps_tracking',
            $wpdb->prefix . 'training_programs'
        );

        foreach ($required as $table) {
            if (!$wpdb->get_var("SHOW TABLES LIKE '$table'")) {
                return false;
            }
        }

        return true;
    }
    
    /**
     * Sørg for at tabellene eksisterer - opprett hvis nødvendig
     */
    public static function ensure_tables_exist() {
        if (!self::tables_exist()) {
            self::create_tables();
        }

        // Hvis treningsprogram-tabellen mangler alene, opprett bare den
        global $wpdb;
        $programs_table = $wpdb->prefix . 'training_programs';
        if (!$wpdb->get_var("SHOW TABLES LIKE '$programs_table'")) {
            self::create_training_programs_table();
        }
        
        // Kjør migrering for å legge til manglende kolonner
        self::migrate_add_missing_columns();
    }
    
    /**
     * Migrer database: Legg til manglende kolonner i eksisterende tabeller
     */
    public static function migrate_add_missing_columns() {
        global $wpdb;
        $sessions_table = $wpdb->prefix . 'training_sessions';
        
        // Sjekk om tabellen eksisterer først
        if (!$wpdb->get_var("SHOW TABLES LIKE '$sessions_table'")) {
            return;
        }
        
        // Hent eksisterende kolonner
        $columns = $wpdb->get_col("DESCRIBE $sessions_table", 0);
        
        // Legg til found_bed hvis mangler
        if (!in_array('found_bed', $columns)) {
            $wpdb->query("ALTER TABLE $sessions_table ADD COLUMN found_bed tinyint(1) DEFAULT NULL COMMENT 'Fant/fant ikke sårleie: 1=ja, 0=nei' AFTER accuracy_percentage");
        }
        
        // Legg til error_count hvis mangler
        if (!in_array('error_count', $columns)) {
            $wpdb->query("ALTER TABLE $sessions_table ADD COLUMN error_count int(11) DEFAULT 0 COMMENT 'Antall utspor/feil' AFTER found_bed");
        }
        
        // Legg til rating hvis mangler
        if (!in_array('rating', $columns)) {
            $wpdb->query("ALTER TABLE $sessions_table ADD COLUMN rating tinyint(1) DEFAULT NULL COMMENT 'Stjerne-rating 1-5' AFTER error_count");
        }
        
        // Legg til evaluation_notes hvis mangler
        if (!in_array('evaluation_notes', $columns)) {
            $wpdb->query("ALTER TABLE $sessions_table ADD COLUMN evaluation_notes text COMMENT 'Spesifikke notater om prestasjon' AFTER rating");
        }
        
        // Legg til ai_evaluation hvis mangler
        if (!in_array('ai_evaluation', $columns)) {
            $wpdb->query("ALTER TABLE $sessions_table ADD COLUMN ai_evaluation text COMMENT 'AI-generert evaluering fra Gemini' AFTER evaluation_notes");
        }
        
        // Legg til ai_rating hvis mangler (for AI-generert rating)
        if (!in_array('ai_rating', $columns)) {
            $wpdb->query("ALTER TABLE $sessions_table ADD COLUMN ai_rating tinyint(1) DEFAULT NULL COMMENT 'AI-generert rating 1-5' AFTER ai_evaluation");
        }
        
        // Legg til xexun_imei i dogs-tabellen
        $dogs_table = $wpdb->prefix . 'dogs';
        if ($wpdb->get_var("SHOW TABLES LIKE '$dogs_table'")) {
            $dog_columns = $wpdb->get_col("DESCRIBE $dogs_table", 0);
            
            if (!in_array('xexun_imei', $dog_columns)) {
                $wpdb->query("ALTER TABLE $dogs_table ADD COLUMN xexun_imei varchar(15) DEFAULT NULL COMMENT 'Xexun GPS tracker IMEI' AFTER notes");
            }
            
            if (!in_array('gps_source', $dog_columns)) {
                $wpdb->query("ALTER TABLE $dogs_table ADD COLUMN gps_source varchar(20) DEFAULT 'phone' COMMENT 'GPS kilde: phone eller xexun' AFTER xexun_imei");
            }
        }
        
        // Legg til source i tracking-tabellen
        $tracking_table = $wpdb->prefix . 'gps_tracking';
        if ($wpdb->get_var("SHOW TABLES LIKE '$tracking_table'")) {
            $tracking_columns = $wpdb->get_col("DESCRIBE $tracking_table", 0);
            
            if (!in_array('dog_id', $tracking_columns)) {
                $wpdb->query("ALTER TABLE $tracking_table ADD COLUMN dog_id bigint(20) UNSIGNED DEFAULT NULL AFTER session_id");
                $wpdb->query("ALTER TABLE $tracking_table ADD KEY dog_id (dog_id)");
            }

            if (!in_array('source', $tracking_columns)) {
                $wpdb->query("ALTER TABLE $tracking_table ADD COLUMN source varchar(20) DEFAULT 'phone' COMMENT 'GPS kilde: phone eller xexun' AFTER timestamp");
            }

            // Backfill dog_id for eksisterende GPS-punkter
            $sessions_table = $wpdb->prefix . 'training_sessions';
            $wpdb->query("UPDATE $tracking_table gt
                          LEFT JOIN $sessions_table ts ON ts.id = gt.session_id
                          SET gt.dog_id = ts.dog_id
                          WHERE gt.dog_id IS NULL AND ts.dog_id IS NOT NULL");
        }
    }

    /**
     * Opprett kun tabellen for treningsprogrammer
     */
    public static function create_training_programs_table() {
        global $wpdb;
        $charset_collate = $wpdb->get_charset_collate();
        $table_programs = $wpdb->prefix . 'training_programs';

        $sql_programs = "CREATE TABLE IF NOT EXISTS $table_programs (
            id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            name varchar(200) NOT NULL,
            description text,
            level varchar(50) NOT NULL,
            week_number int(11),
            recommended_length_meters int(11),
            recommended_age_hours int(11),
            instructions text,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY level (level)
        ) $charset_collate;";

        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql_programs);

        // Fallback: direkte CREATE TABLE hvis dbDelta ikke opprettet den
        if (!$wpdb->get_var("SHOW TABLES LIKE '$table_programs'")) {
            $wpdb->query($sql_programs);
        }

        // Sett inn standardprogrammer hvis tom
        self::insert_default_training_programs();
    }
    
    /**
     * Opprett database-tabeller
     */
    public static function create_tables() {
        global $wpdb;
        $charset_collate = $wpdb->get_charset_collate();
        
        // Tabell for hunder
        $table_dogs = $wpdb->prefix . 'dogs';
        $sql_dogs = "CREATE TABLE IF NOT EXISTS $table_dogs (
            id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            user_id bigint(20) UNSIGNED NOT NULL,
            name varchar(100) NOT NULL,
            breed varchar(100),
            birth_date date,
            training_level varchar(50) DEFAULT 'beginner',
            notes text,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY user_id (user_id)
        ) $charset_collate;";
        
        // Tabell for spor (planlagte ruter)
        $table_trails = $wpdb->prefix . 'trails';
        $sql_trails = "CREATE TABLE IF NOT EXISTS $table_trails (
            id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            user_id bigint(20) UNSIGNED NOT NULL,
            name varchar(200) NOT NULL,
            description text,
            length_meters int(11) NOT NULL,
            difficulty varchar(50) DEFAULT 'easy',
            terrain_type varchar(100),
            age_hours int(11) DEFAULT 0,
            blood_amount_ml int(11) DEFAULT 0,
            wind_direction varchar(50),
            temperature decimal(5,2),
            weather_conditions varchar(100),
            notes text,
            desired_age_hours int(11) DEFAULT NULL,
            alarm_at datetime DEFAULT NULL,
            alarm_sent tinyint(1) DEFAULT 0,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY user_id (user_id)
        ) $charset_collate;";
        
        // Tabell for GPS-punkter i spor
        $table_trail_points = $wpdb->prefix . 'trail_points';
        $sql_trail_points = "CREATE TABLE IF NOT EXISTS $table_trail_points (
            id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            trail_id bigint(20) UNSIGNED NOT NULL,
            point_order int(11) NOT NULL,
            latitude decimal(10, 8) NOT NULL,
            longitude decimal(11, 8) NOT NULL,
            altitude decimal(8, 2),
            point_type varchar(50) DEFAULT 'waypoint',
            description text,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY trail_id (trail_id),
            KEY point_order (point_order)
        ) $charset_collate;";
        
        // Tabell for treningsøkter
        $table_sessions = $wpdb->prefix . 'training_sessions';
        $sql_sessions = "CREATE TABLE IF NOT EXISTS $table_sessions (
            id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            user_id bigint(20) UNSIGNED NOT NULL,
            dog_id bigint(20) UNSIGNED NOT NULL,
            trail_id bigint(20) UNSIGNED,
            session_date datetime NOT NULL,
            duration_minutes int(11),
            completed tinyint(1) DEFAULT 0,
            success_rate decimal(5,2),
            average_speed decimal(5,2),
            accuracy_percentage decimal(5,2),
            found_bed tinyint(1) DEFAULT NULL COMMENT 'Fant/fant ikke sårleie: 1=ja, 0=nei',
            error_count int(11) DEFAULT 0 COMMENT 'Antall utspor/feil',
            rating tinyint(1) DEFAULT NULL COMMENT 'Stjerne-rating 1-5',
            evaluation_notes text COMMENT 'Spesifikke notater om prestasjon',
            ai_evaluation text COMMENT 'AI-generert evaluering fra Gemini',
            notes text,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY user_id (user_id),
            KEY dog_id (dog_id),
            KEY trail_id (trail_id)
        ) $charset_collate;";
        
        // Tabell for GPS-tracking under treningsøkt
        $table_tracking = $wpdb->prefix . 'gps_tracking';
        $sql_tracking = "CREATE TABLE IF NOT EXISTS $table_tracking (
            id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            session_id bigint(20) UNSIGNED NOT NULL,
            dog_id bigint(20) UNSIGNED DEFAULT NULL,
            timestamp datetime NOT NULL,
            latitude decimal(10, 8) NOT NULL,
            longitude decimal(11, 8) NOT NULL,
            altitude decimal(8, 2),
            accuracy decimal(8, 2),
            speed decimal(5, 2),
            heading decimal(5, 2),
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY session_id (session_id),
            KEY dog_id (dog_id),
            KEY timestamp (timestamp)
        ) $charset_collate;";
        
        // Tabell for treningsprogrammer/maler
        $table_programs = $wpdb->prefix . 'training_programs';
        $sql_programs = "CREATE TABLE IF NOT EXISTS $table_programs (
            id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            name varchar(200) NOT NULL,
            description text,
            level varchar(50) NOT NULL,
            week_number int(11),
            recommended_length_meters int(11),
            recommended_age_hours int(11),
            instructions text,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY level (level)
        ) $charset_collate;";
        
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql_dogs);
        dbDelta($sql_trails);
        dbDelta($sql_trail_points);
        dbDelta($sql_sessions);
        dbDelta($sql_tracking);
        dbDelta($sql_programs);

        // Push subscriptions
        $table_push = $wpdb->prefix . 'push_subscriptions';
        $sql_push = "CREATE TABLE IF NOT EXISTS $table_push (
            id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            user_id bigint(20) UNSIGNED NOT NULL,
            endpoint text NOT NULL,
            p256dh varchar(255),
            auth varchar(255),
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY user_id (user_id)
        ) $charset_collate;";
        dbDelta($sql_push);
        
        // Sett inn standard treningsprogrammer
        self::insert_default_training_programs();
    }
    
    /**
     * Sett inn standard treningsprogrammer basert på forskning
     */
    private static function insert_default_training_programs() {
        global $wpdb;
        $table = $wpdb->prefix . 'training_programs';
        
        // Sjekk om data allerede er satt inn
        $count = $wpdb->get_var("SELECT COUNT(*) FROM $table");
        if ($count > 0) {
            return;
        }
        
        $programs = array(
            // Nivå 1: Nybegynner (Uke 1-4)
            array(
                'name' => 'Uke 1: Introduksjon til blodspor',
                'description' => 'Første møte med blodspor - korte, enkle spor for å vekke interesse og bygge motivasjon.',
                'level' => 'beginner',
                'week_number' => 1,
                'recommended_length_meters' => 50,
                'recommended_age_hours' => 1,
                'instructions' => 'Legg et rett, kort spor (50m) i lett medvind på åpent terreng. Plasser godbiter hver 10. meter for motivasjon. Hold hunden i 5m line og la den selv finne fram. Ros aktivt ved markering. Gjenta 2-3 ganger per uke. Dette bygger positiv assosiasjon til blodspor.'
            ),
            array(
                'name' => 'Uke 2: Øke lengde gradvis',
                'description' => 'Bygge utholdenhet og arbeidsglede - doble lengden mens vi styrker sporholdigheten.',
                'level' => 'beginner',
                'week_number' => 2,
                'recommended_length_meters' => 100,
                'recommended_age_hours' => 2,
                'instructions' => 'Øk til 100m spor med rett linje. Fortsatt medvind og åpent terreng. Begynn å redusere godbiter - kun ved start, midtveis og slutt. Observer hundens kroppsspråk: reiser den halen ved lukten? Holder den nesen mot bakken? Begynner den å markere naturlig? Øk alderen til 2 timer for å trene luktdiskriminering. Tren 2-3 ganger per uke.'
            ),
            array(
                'name' => 'Uke 3: Variere underlag',
                'description' => 'Allsidig trening på ulike underlag - hunden må lære å følge spor både i skog og mark.',
                'level' => 'beginner',
                'week_number' => 3,
                'recommended_length_meters' => 150,
                'recommended_age_hours' => 3,
                'instructions' => 'Øk til 150m spor. Veksle mellom ulike underlag: skog, åpen mark, gress, grusvei. Ulike underlag holder ulik lukt - dette lærer hunden allsidighet. Introduser en svak sving (30-45 grader) midtveis i sporet. Øk alder til 3 timer. Ingen godbiter - kun ros ved slutt. Observer om hunden stopper opp ved svingen og finner sporet videre selv. Tren 2 ganger per uke.'
            ),
            array(
                'name' => 'Uke 4: Introdusere svinger',
                'description' => 'Utvikle sporholdighet gjennom svinger - hunden lærer å søke aktivt når sporet endrer retning.',
                'level' => 'beginner',
                'week_number' => 4,
                'recommended_length_meters' => 200,
                'recommended_age_hours' => 4,
                'instructions' => 'Øk til 200m spor med 1-2 svinger (45-60 grader). Plasser svingene med minst 50m mellomrom slik at hunden får arbeide seg inn i sporet først. Øk alder til 4 timer. Hvis hunden mister sporet i svingen, stå stille og la den søke selv - ikke gi hint. Ros markering og konsentrasjon. Varierte underlag. Tren 2 ganger per uke. Nå begynner grunnlaget å bli solid.'
            ),
            
            // Nivå 2: Videregående (Uke 5-8)
            array(
                'name' => 'Uke 5: Introdusere flere svinger',
                'description' => 'Økt kompleksitet med flere svinger og variert terreng - hunden må lære å søke aktivt ved hver sving.',
                'level' => 'intermediate',
                'week_number' => 5,
                'recommended_length_meters' => 250,
                'recommended_age_hours' => 5,
                'instructions' => 'Spor på 250m med 3 svinger (45-90 grader). Variere terreng: veksle mellom skog og åpen mark. Øk alder til 5 timer. Fokuser på at hunden stopper opp ved hver sving, søker og finner sporet videre. Ros markering ved usikkerhet. Hvis hunden løper forbi en sving, la den selv søke tilbake. Tren 2 ganger per uke. Dette lærer hunden aktiv søking.'
            ),
            array(
                'name' => 'Uke 6: Skarpere vinkler',
                'description' => 'Introdusere 90-graders svinger - hunden må stoppe og søke systematisk for å finne sporet videre.',
                'level' => 'intermediate',
                'week_number' => 6,
                'recommended_length_meters' => 300,
                'recommended_age_hours' => 6,
                'instructions' => 'Øk til 300m spor med minst 2 rette vinkler (90 grader) og 2 mildere svinger. Alder 6 timer. Plasser en rett vinkel midtveis og en mot slutten. Gå gjennom krevende terreng som tett kratt eller over bekk. Hunden skal markere ved usikkerhet (sette seg, stoppe) og søke systematisk. Ros rolig arbeid og sikkerhet. Tren 2 ganger per uke.'
            ),
            array(
                'name' => 'Uke 7: Øke lengde og utholdenhet',
                'description' => 'Bygge utholdenhet med lengre spor - hunden må holde konsentrasjon over lengre tid.',
                'level' => 'intermediate',
                'week_number' => 7,
                'recommended_length_meters' => 400,
                'recommended_age_hours' => 7,
                'instructions' => 'Øk til 400m spor, 7 timer gamle. Inkluder 4 svinger, minst 2 rette vinkler. Variert terreng: kryss stier, gå gjennom høyt gress, over steinrøyser. Observer hundens utholdenhet - tar den pauser? Holder den nesen mot bakken hele veien? Juster tempo hvis hunden begynner å løpe. Tren 1-2 ganger per uke.'
            ),
            array(
                'name' => 'Uke 8: Gammel lukt og krevende terreng',
                'description' => 'Forberede for nattgamle spor - hunden må lære å følge svak lukt i vanskelig terreng.',
                'level' => 'intermediate',
                'week_number' => 8,
                'recommended_length_meters' => 450,
                'recommended_age_hours' => 8,
                'instructions' => 'Spor på 450m, 8+ timer gamle (legg på morgenen, tren på kvelden). Inkluder 5 svinger, minst 2 rette vinkler. Bruk 0,25L blod for å øke vanskelighetsgrad. Legg spor gjennom vanskelig terreng: tett kratt, steinete mark, over bekk. Hunden skal jobbe systematisk og rolig. Ros ved markering og sikkerhet. Tren 1 gang per uke, god hvile mellom økter.'
            ),
            
            // Nivå 3: Avansert (Uke 9-12)
            array(
                'name' => 'Uke 9: Nattgamle spor og sikkerhet',
                'description' => 'Introdusere nattgamle spor - hunden må lære å jobbe med svært gammel lukt.',
                'level' => 'advanced',
                'week_number' => 9,
                'recommended_length_meters' => 500,
                'recommended_age_hours' => 10,
                'instructions' => 'Spor på 500m, 10+ timer gamle (legg kvelden før, tren på morgenen). Inkluder minst 3 rette vinkler (90 grader) med 100m+ mellom hver. Bruk 0,3L blod jevnt fordelt. Fokus på rolig, systematisk arbeid. Hunden skal markere tydelig ved usikkerhet (stoppe, sitte) og søke metodisk. Variert terreng. Observer sikkerhet i arbeidet. Tren 1 gang per uke.'
            ),
            array(
                'name' => 'Uke 10: Kryssende spor og distraksjoner',
                'description' => 'Håndtere distraksjoner - hunden må holde seg til rett spor når det krysser andre lukter.',
                'level' => 'advanced',
                'week_number' => 10,
                'recommended_length_meters' => 550,
                'recommended_age_hours' => 11,
                'instructions' => 'Spor på 550m, 11 timer gammelt. Legg sporet gjennom område med mye dyreliv eller kryss bevisst andre stier. Inkluder 3-4 rette vinkler. Bruk 0,3L blod. Hunden skal ignorere fremmede lukter og holde seg til blodsporet. Hvis hunden avviker, stå stille og la den selv finne tilbake. Ros sikkerhet og konsentrasjon. Tren 1 gang per uke.'
            ),
            array(
                'name' => 'Uke 11: Full godkjenningslengde',
                'description' => 'Godkjenningskrav oppfylt - 600m nattgammelt spor med alle elementer på plass.',
                'level' => 'advanced',
                'week_number' => 11,
                'recommended_length_meters' => 600,
                'recommended_age_hours' => 12,
                'instructions' => 'Full godkjenningslengde: 600m spor, minimum 12 timer gammelt (legg kvelden før, tren neste dag). Minst 3 rette vinkler (90 grader) plassert strategisk med god avstand. Bruk nøyaktig 0,3L blod jevnt fordelt. Hunden føres i 5-10m line. Terreng som ved prøve: veksling skog/mark. Ingen godbiter, ingen hint - kun ros ved slutt. Observer sikkerhet og systematisk arbeid. Tren 1 gang per 10. dag.'
            ),
            array(
                'name' => 'Uke 12: Prøveforberedelse og finpuss',
                'description' => 'Siste finpuss før prøve - trene under prøveforhold og bygge selvtillit.',
                'level' => 'advanced',
                'week_number' => 12,
                'recommended_length_meters' => 600,
                'recommended_age_hours' => 12,
                'instructions' => 'Trening under prøveforhold: 600m, 12+ timer gammelt, 3+ rette vinkler, 0,3L blod jevnt fordelt. Simuler prøvesituasjon: ukjent terreng om mulig, tren med tilskuer. Hunden skal vise ro, sikkerhet og systematisk arbeid gjennom hele sporet. Fokus på tempo - ikke for fort, ikke for sakte. Marker tydelig ved usikkerhet. Tren maksimalt 1 gang per 14. dag for å holde motivasjon høy. Hunden er nå klar for godkjenningsprøve!'
            ),
        );
        
        foreach ($programs as $program) {
            $wpdb->insert($table, $program);
        }
    }

    /**
     * Reseed treningsprogram-tabellen ved å tømme og sette inn default-data
     */
    public static function reseed_training_programs() {
        global $wpdb;
        $table = $wpdb->prefix . 'training_programs';
        // Tøm tabellen og sett inn på nytt
        $wpdb->query("TRUNCATE TABLE $table");
        self::insert_default_training_programs();
    }
}
