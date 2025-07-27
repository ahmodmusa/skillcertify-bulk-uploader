<?php
if ( ! defined( 'ABSPATH' ) ) exit;
global $wpdb;
// No longer needed: $skill_tests = get_posts([...]); // Removed for full test upload

// Handle upload
$results = $preview = $errors = [];
$questions = [];
$selected_test = 0;
$overwrite = false;
$prev_count = 0;

if ( isset($_POST['sc_bulk_upload_nonce']) && wp_verify_nonce($_POST['sc_bulk_upload_nonce'], 'sc_bulk_upload') ) {
    if ( ! current_user_can('edit_posts') ) {
        $errors[] = __('Permission denied.', 'sc-bulk-uploader');
    } elseif ( empty($_FILES['csv_file']['tmp_name']) ) {
        $errors[] = __('No file uploaded.', 'sc-bulk-uploader');
    } else {
        $overwrite = !empty($_POST['overwrite']);
        $file = $_FILES['csv_file'];
        $mime = mime_content_type($file['tmp_name']);
        $allowed_mimes = ['text/csv', 'text/plain', 'application/vnd.ms-excel'];
        if ( ! in_array($mime, $allowed_mimes) ) {
            $errors[] = __('Invalid file type.', 'sc-bulk-uploader');
        } elseif ( $file['size'] > 1024*1024 ) {
            $errors[] = __('File too large. 1MB max.', 'sc-bulk-uploader');
        } else {
            require_once SC_BULK_UPLOADER_PATH . 'includes/class-sc-csv-parser.php';
            $parser = new SC_CSV_Parser();
            if ( $parser->parse( $file['tmp_name'] ) ) {
                $questions = $parser->rows;
                // Preview before save
                if ( isset($_POST['preview']) ) {
                    $preview = $questions;
                } elseif ( isset($_POST['submit']) ) {
                    // Group questions by test_title
                    $tests = array();
                    foreach ($questions as $q) {
                        $key = $q['test_title'];
                        if (!isset($tests[$key])) {
                            $tests[$key] = array(
                                'test_description' => $q['test_description'],
                                'test_category' => $q['test_category'],
                                'test_difficulty' => $q['test_difficulty'],
                                'questions' => array(),
                            );
                        }
                        $tests[$key]['questions'][] = array(
                            'question' => $q['question'],
                            'answers' => array($q['option_1'],$q['option_2'],$q['option_3'],$q['option_4']),
                            'correct' => intval($q['correct_option'])-1,
                        );
                    }
                    $created = $skipped = $overwritten = 0;
                    foreach ($tests as $title => $test) {
                        // Check if a skill_test post with this title exists
                        $existing = get_page_by_title($title, OBJECT, 'skill_test');
                        if ($existing) {
                            if ($overwrite) {
                                // Overwrite: update post content, meta, taxonomy
                                wp_update_post(array(
                                    'ID' => $existing->ID,
                                    'post_content' => $test['test_description'],
                                ));
                                update_post_meta($existing->ID, '_sc_questions', $test['questions']);
                                update_post_meta($existing->ID, '_sc_difficulty_level', $test['test_difficulty']);
                                // Category
                                if (!empty($test['test_category'])) {
                                    wp_set_object_terms($existing->ID, $test['test_category'], 'skill_category');
                                }
                                $overwritten++;
                            } else {
                                $skipped++;
                                continue;
                            }
                        } else {
                            // Create new skill_test post
                            $post_id = wp_insert_post(array(
                                'post_title' => $title,
                                'post_content' => $test['test_description'],
                                'post_type' => 'skill_test',
                                'post_status' => 'publish',
                            ));
                            if ($post_id) {
                                update_post_meta($post_id, '_sc_questions', $test['questions']);
                                update_post_meta($post_id, '_sc_difficulty_level', $test['test_difficulty']);
                                if (!empty($test['test_category'])) {
                                    wp_set_object_terms($post_id, $test['test_category'], 'skill_category');
                                }
                                $created++;
                            }
                        }
                    }
                    if ($created) $results[] = sprintf(__('Created %d new tests.', 'sc-bulk-uploader'), $created);
                    if ($overwritten) $results[] = sprintf(__('Overwritten %d existing tests.', 'sc-bulk-uploader'), $overwritten);
                    if ($skipped) $results[] = sprintf(__('Skipped %d duplicate tests (no overwrite).', 'sc-bulk-uploader'), $skipped);
                }
            } else {
                $errors = array_merge($errors, $parser->errors);
            }
        }
    }
}

// Sample CSV for full test upload
$sample_csv = "test_title,test_description,test_category,test_difficulty,question,option_1,option_2,option_3,option_4,correct_option\nMath Basics,\"A simple math test\",General,Easy,What is 2+2?,3,4,5,6,2\nMath Basics,\"A simple math test\",General,Easy,What is 3*3?,6,7,8,9,4\nScience 101,\"Intro to science\",Science,Medium,What is H2O?,Water,Air,Fire,Earth,1\n";
?>
<div class="wrap">
    <h1><?php esc_html_e('SkillCertify Bulk Upload', 'sc-bulk-uploader'); ?></h1>
    <?php if ( $results ) : ?>
        <div class="notice notice-success"><ul><?php foreach($results as $msg) echo '<li>'.esc_html($msg).'</li>'; ?></ul></div>
    <?php endif; ?>
    <?php if ( $errors ) : ?>
        <div class="notice notice-error"><ul><?php foreach($errors as $msg) echo '<li>'.esc_html($msg).'</li>'; ?></ul></div>
    <?php endif; ?>
    <form method="post" enctype="multipart/form-data">
        <?php wp_nonce_field('sc_bulk_upload', 'sc_bulk_upload_nonce'); ?>
        <table class="form-table">
            
            <tr>
                <th><label for="csv_file"><?php esc_html_e('CSV File', 'sc-bulk-uploader'); ?></label></th>
                <td><input type="file" name="csv_file" id="csv_file" accept=".csv,text/csv" required /></td>
            </tr>
            <tr>
                <th><label for="overwrite"><?php esc_html_e('Overwrite existing?', 'sc-bulk-uploader'); ?></label></th>
                <td><input type="checkbox" name="overwrite" id="overwrite" value="1" <?php checked($overwrite); ?> /> <label for="overwrite"><?php esc_html_e('Replace all existing questions', 'sc-bulk-uploader'); ?></label></td>
            </tr>
        </table>
        <p>
            <button type="submit" name="preview" class="button"><?php esc_html_e('Preview', 'sc-bulk-uploader'); ?></button>
            <button type="submit" name="submit" class="button button-primary"><?php esc_html_e('Upload', 'sc-bulk-uploader'); ?></button>
            <a href="data:text/csv;charset=utf-8,<?php echo rawurlencode($sample_csv); ?>" download="sample_questions.csv" class="button"><?php esc_html_e('Download Sample CSV', 'sc-bulk-uploader'); ?></a>
        </p>
    </form>
    <?php if ( $preview ) : ?>
        <h2><?php esc_html_e('Preview: Skill Tests to be Created', 'sc-bulk-uploader'); ?></h2>
        <?php
        // Group questions by test_title
        $tests = array();
        foreach ($preview as $q) {
            $key = $q['test_title'];
            if (!isset($tests[$key])) {
                $tests[$key] = array(
                    'test_description' => $q['test_description'],
                    'test_category' => $q['test_category'],
                    'test_difficulty' => $q['test_difficulty'],
                    'questions' => array(),
                );
            }
            $tests[$key]['questions'][] = $q;
        }
        ?>
        <ul style="margin-bottom:1em;">
        <?php foreach ($tests as $title => $test): ?>
            <li><strong><?php echo esc_html($title); ?></strong> —
                <?php echo esc_html($test['test_description']); ?> | 
                <em><?php echo esc_html($test['test_category']); ?></em> | 
                <?php echo esc_html($test['test_difficulty']); ?> | 
                <?php printf(esc_html__('%d questions', 'sc-bulk-uploader'), count($test['questions'])); ?>
            </li>
        <?php endforeach; ?>
        </ul>
        <?php foreach ($tests as $title => $test): ?>
            <h3 style="margin-top:1em;"><?php echo esc_html($title); ?> (<?php echo esc_html($test['test_category']); ?>, <?php echo esc_html($test['test_difficulty']); ?>)</h3>
            <p><?php echo esc_html($test['test_description']); ?></p>
            <table class="widefat">
                <thead>
                    <tr>
                        <th><?php esc_html_e('Question', 'sc-bulk-uploader'); ?></th>
                        <th><?php esc_html_e('Option 1', 'sc-bulk-uploader'); ?></th>
                        <th><?php esc_html_e('Option 2', 'sc-bulk-uploader'); ?></th>
                        <th><?php esc_html_e('Option 3', 'sc-bulk-uploader'); ?></th>
                        <th><?php esc_html_e('Option 4', 'sc-bulk-uploader'); ?></th>
                        <th><?php esc_html_e('Correct', 'sc-bulk-uploader'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($test['questions'] as $q): ?>
                        <tr>
                            <td><?php echo esc_html($q['question']); ?></td>
                            <td><?php echo esc_html($q['option_1']); ?></td>
                            <td><?php echo esc_html($q['option_2']); ?></td>
                            <td><?php echo esc_html($q['option_3']); ?></td>
                            <td><?php echo esc_html($q['option_4']); ?></td>
                            <td><?php echo esc_html($q['correct_option']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endforeach; ?>
    <?php endif; ?>
</div>
