<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class SC_CSV_Parser {
    public $rows = [];
    public $errors = [];
    public $header = [];

    /**
     * Parse uploaded CSV file
     * @param string $file_path
     * @return bool
     */
    public function parse( $file_path ) {
        $this->rows = [];
        $this->errors = [];
        $this->header = [];
        if ( ! file_exists( $file_path ) ) {
            $this->errors[] = __('File not found.', 'sc-bulk-uploader');
            return false;
        }
        $handle = fopen( $file_path, 'r' );
        if ( ! $handle ) {
            $this->errors[] = __('Unable to open file.', 'sc-bulk-uploader');
            return false;
        }
        $this->header = fgetcsv( $handle );
        // Normalize header: trim whitespace, remove UTF-8 BOM if present, and lowercase for comparison
        $normalize = function( $h ) {
            if ($h === null) { return ''; }
            // Remove UTF-8 BOM from the start if present
            $h = preg_replace('/^\xEF\xBB\xBF/', '', $h);
            return strtolower(trim($h));
        };
        $normalized_header = array_map( $normalize, $this->header );

        $expected_full = ['test_title','test_description','test_category','test_difficulty','question','option_1','option_2','option_3','option_4','correct_option'];
        $expected_min  = ['question','option_1','option_2','option_3','option_4','correct_option'];

        $using_full = ($normalized_header === $expected_full);
        $using_min  = ($normalized_header === $expected_min);

        if ( ! $using_full && ! $using_min ) {
            $this->errors[] = __('Invalid CSV header. Expected either: test_title,test_description,test_category,test_difficulty,question,option_1,option_2,option_3,option_4,correct_option OR question,option_1,option_2,option_3,option_4,correct_option', 'sc-bulk-uploader');
            fclose($handle);
            return false;
        }
        $row_num = 1;
        while ( ( $data = fgetcsv( $handle ) ) !== false ) {
            $row_num++;
            $row = array_map('sanitize_text_field', $data);

            if ( $using_full ) {
                if ( count($row) !== 10 ) {
                    $this->errors[] = sprintf(__('Row %d: Incorrect number of columns for full schema (expected 10).', 'sc-bulk-uploader'), $row_num);
                    continue;
                }
                // Validate correct_option
                if ( ! in_array( $row[9], ['1','2','3','4'], true ) ) {
                    $this->errors[] = sprintf(__('Row %d: correct_option must be 1,2,3,4.', 'sc-bulk-uploader'), $row_num);
                    continue;
                }
                $this->rows[] = [
                    'test_title' => $row[0],
                    'test_description' => $row[1],
                    'test_category' => $row[2],
                    'test_difficulty' => $row[3],
                    'question' => $row[4],
                    'option_1' => $row[5],
                    'option_2' => $row[6],
                    'option_3' => $row[7],
                    'option_4' => $row[8],
                    'correct_option' => $row[9],
                ];
            } else { // minimal
                if ( count($row) !== 6 ) {
                    $this->errors[] = sprintf(__('Row %d: Incorrect number of columns for minimal schema (expected 6).', 'sc-bulk-uploader'), $row_num);
                    continue;
                }
                if ( ! in_array( $row[5], ['1','2','3','4'], true ) ) {
                    $this->errors[] = sprintf(__('Row %d: correct_option must be 1,2,3,4.', 'sc-bulk-uploader'), $row_num);
                    continue;
                }
                $this->rows[] = [
                    'test_title' => '',
                    'test_description' => '',
                    'test_category' => '',
                    'test_difficulty' => '',
                    'question' => $row[0],
                    'option_1' => $row[1],
                    'option_2' => $row[2],
                    'option_3' => $row[3],
                    'option_4' => $row[4],
                    'correct_option' => $row[5],
                ];
            }
        }
        fclose($handle);
        return empty($this->errors);
    }
}
