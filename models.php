<?php
// Function to get all 3D model files from the 3D folder
function get3DModels() {
    $models = [];
    $supported_formats = ['glb', 'gltf', 'fbx', 'obj'];

    // Descriptions for each artifact
    $descriptions = [
        'angklung_java' => 'A traditional Javanese musical instrument made of bamboo tubes attached to a bamboo frame. When shaken, it produces a rattling sound that has become synonymous with Indonesian music, particularly from Java island.',
        'borobudur_temple' => 'A 9th-century Mahayana Buddhist temple in Central Java, Indonesia. It is the world\'s largest Buddhist temple and a UNESCO World Heritage Site, featuring over 2,600 relief panels and 504 Buddha statues.',
        'gamelan' => 'A traditional Indonesian ensemble of percussion instruments including metallophones, xylophones, drums, and gongs, forming the backbone of Indonesian classical music.',
        'keris_emas' => 'A golden keris with ornate decorations, representing the pinnacle of Javanese metalwork artistry. Often used by royalty and nobility in ceremonial contexts.',
        'mandau' => 'This traditional Dayak weapon represents the cultural heritage of Borneo. The intricate design and craftsmanship showcase the skill of indigenous artisans.',
        'sape' => 'A traditional boat-shaped lute from Sarawak, Malaysia, played by the Kenyah and other Dayak peoples. It features a distinctive carved head and is used in storytelling and ceremonies.'
    ];

    if ($handle = opendir('3d')) {
        while (false !== ($entry = readdir($handle))) {
            $ext = strtolower(pathinfo($entry, PATHINFO_EXTENSION));
            if (in_array($ext, $supported_formats)) {
                $name = pathinfo($entry, PATHINFO_FILENAME);
                $models[] = [
                    'filename' => $entry,
                    'name' => str_replace('_', ' ', $name), // Convert underscores to spaces
                    'path' => '3d/' . $entry,
                    'thumbnail' => 'images/' . $name . '-thumb.jpg',
                    'description' => isset($descriptions[$name]) ? $descriptions[$name] : 'Traditional Indonesian artifact with cultural significance.'
                ];
            }
        }
        closedir($handle);
    }

    // Sort models alphabetically by name
    usort($models, function($a, $b) {
        return strcmp($a['name'], $b['name']);
    });

    return $models;
}

// Get all 3D models
$models = get3DModels();
?>