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
        $expected = ['test_title','test_description','test_category','test_difficulty','question','option_1','option_2','option_3','option_4','correct_option'];
        if ( array_map('strtolower', $this->header) !== $expected ) {
            $this->errors[] = __('Invalid CSV header. Expected: question,option_1,option_2,option_3,option_4,correct_option', 'sc-bulk-uploader');
            fclose($handle);
            return false;
        }
        $row_num = 1;
        while ( ( $data = fgetcsv( $handle ) ) !== false ) {
            $row_num++;
            if ( count($data) !== 10 ) {
                $this->errors[] = sprintf(__('Row %d: Incorrect number of columns.', 'sc-bulk-uploader'), $row_num);
                continue;
            }
            $row = array_map('sanitize_text_field', $data);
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
        }
        fclose($handle);
        return empty($this->errors);
    }
}
