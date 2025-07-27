<?php
// Adds an Import button to the Skill Test list page (edit.php?post_type=skill_test)
add_action('admin_head', function() {
    global $typenow;
    if ($typenow === 'skill_test' && isset($_GET['post_type']) && $_GET['post_type'] === 'skill_test') {
        $bulk_url = admin_url('admin.php?page=skillcertify-bulk-upload');
        echo '<style>.sc-import-btn {margin-left:8px;}</style>';
        echo '<script>document.addEventListener("DOMContentLoaded",function(){
          var h1 = document.querySelector(".wrap h1");
          if(h1){
            var btn = document.createElement("a");
            btn.href = "' . esc_js($bulk_url) . '";
            btn.className = "page-title-action sc-import-btn";
            btn.innerText = "Import (Bulk Upload)";
            h1.parentNode.insertBefore(btn, h1.nextSibling);
          }
        });</script>';
    }
});
