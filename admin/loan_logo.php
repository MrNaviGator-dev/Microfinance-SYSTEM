<?php
// This script generates a simple logo image for the loan institution
header('Content-Type: image/png');

// Create a blank image
$width = 300;
$height = 100;
$image = imagecreatetruecolor($width, $height);

// Define colors
$white = imagecolorallocate($image, 255, 255, 255);
$blue = imagecolorallocate($image, 30, 144, 255);
$darkBlue = imagecolorallocate($image, 0, 0, 128);
$gray = imagecolorallocate($image, 200, 200, 200);

// Fill background
imagefilledrectangle($image, 0, 0, $width, $height, $white);

// Draw a rounded rectangle for the background
imagefilledrectangle($image, 10, 10, $width-10, $height-10, $blue);

// Draw the text
$font = 5; // Built-in font
$text = "LOAN INSTITUTION";
$textWidth = imagefontwidth($font) * strlen($text);
$textHeight = imagefontheight($font);
$x = ($width - $textWidth) / 2;
$y = 40;

// Add text shadow
imagestring($image, $font, $x+1, $y+1, $text, $darkBlue);
// Add main text
imagestring($image, $font, $x, $y, $text, $white);

// Add a tagline
$tagline = "Financial Services";
$taglineWidth = imagefontwidth(3) * strlen($tagline);
$taglineX = ($width - $taglineWidth) / 2;
imagestring($image, 3, $taglineX, $y + $textHeight + 5, $tagline, $white);

// Output the image
imagepng($image);
imagedestroy($image);
?>
