<?php
// This script ensures all 3D models have corresponding thumbnail images
// In a real scenario, you would have actual 3D model files in GLB/GLTF format

// Define the models that should exist
$expected_models = [
    'angklung_java',
    'borobudur_temple',
    'gamelan',
    'keris_emas',
    'mandau',
    'sape'
];

foreach($expected_models as $model) {
    $filename = "3d/{$model}.glb";

    // Check if the 3D model file exists
    if(!file_exists($filename)) {
        // Create a placeholder file if it doesn't exist
        if (!is_dir('3d')) {
            mkdir('3d', 0755, true);
        }
        file_put_contents($filename, "Placeholder for {$model}.glb");
    }

    // Create a corresponding thumbnail if it doesn't exist
    $thumb_filename = "images/{$model}-thumb.jpg";
    if(!file_exists($thumb_filename)) {
        // Create the images directory if it doesn't exist
        if (!is_dir('images')) {
            mkdir('images', 0755, true);
        }

        // Copy the default thumbnail as placeholder if it exists
        if(file_exists("images/default-thumb.jpg")) {
            copy("images/default-thumb.jpg", $thumb_filename);
        } else {
            // If no default thumbnail exists, create a simple placeholder
            createPlaceholderImage($thumb_filename, $model);
        }
    }
}

// Function to create a simple placeholder image
function createPlaceholderImage($filename, $text) {
    // Create a 400x300 image
    $width = 400;
    $height = 300;
    $image = imagecreate($width, $height);

    // Allocate colors
    $background = imagecolorallocate($image, 139, 69, 19); // Brown background
    $textColor = imagecolorallocate($image, 255, 255, 255); // White text

    // Fill the background
    imagefilledrectangle($image, 0, 0, $width, $height, $background);

    // Add text to the image
    $font_size = 5;
    $text_width = imagefontwidth($font_size) * strlen($text);
    $text_height = imagefontheight($font_size);
    $x = ($width - $text_width) / 2;
    $y = ($height - $text_height) / 2;

    imagestring($image, $font_size, $x, $y, $text, $textColor);

    // Save the image
    imagejpeg($image, $filename);

    // Free up memory
    imagedestroy($image);
}

echo "Collection validation complete. All models and thumbnails have been checked/created.";
?>