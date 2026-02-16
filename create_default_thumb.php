<?php
// Create a simple placeholder image
$width = 400;
$height = 300;
$image = imagecreate($width, $height);

// Allocate colors
$background = imagecolorallocate($image, 139, 69, 19); // Brown background
$textColor = imagecolorallocate($image, 255, 255, 255); // White text
$borderColor = imagecolorallocate($image, 205, 127, 50); // Gold accent

// Fill the background
imagefilledrectangle($image, 0, 0, $width, $height, $background);

// Draw a border
imagerectangle($image, 0, 0, $width-1, $height-1, $borderColor);

// Add text to the image
$text = "NO IMAGE";
$font_size = 5;
$text_width = imagefontwidth($font_size) * strlen($text);
$text_height = imagefontheight($font_size);
$x = ($width - $text_width) / 2;
$y = ($height - $text_height) / 2;

imagestring($image, $font_size, $x, $y, $text, $textColor);

// Save the image
imagejpeg($image, 'c:\xampp\htdocs\ruangke3\images\default-thumb.jpg');

// Free up memory
imagedestroy($image);

echo "Default thumbnail created successfully.";
?>