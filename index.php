<?php include 'models.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>RuangKE3 Museum - 3D Collection</title>
    <link rel="stylesheet" href="styles.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/three.js/r128/three.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/three@0.128/examples/js/controls/OrbitControls.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/three@0.128/examples/js/loaders/GLTFLoader.js"></script>
</head>
<body>
    <!-- Loading Screen -->
    <div class="loading-screen" id="loadingScreen">
        <div class="door-container">
            <div class="door-left" id="doorLeft"></div>
            <div class="door-right" id="doorRight"></div>
            <div class="loading-content" id="loadingContent">
                <div class="loading-logo">Ruang KE 3</div>
                <div class="loading-subtitle">Virtual Museum Experience</div>
            </div>
        </div>
    </div>

    <!-- Bookshelf Interface -->
    <div class="bookshelf-container" id="bookshelfContainer">
        <button class="close-bookshelf" id="closeBookshelf">&times;</button>
        <div class="bookshelf-header">
            <h2>Select an Artifact</h2>
            <p>Choose from our collection of traditional Indonesian artifacts to explore in 3D</p>
        </div>
        <div class="bookshelf" id="bookshelf">
            <?php foreach($models as $model):
                $imagePath = "images/" . str_replace(['.glb', '.gltf', '.fbx', '.obj'], '-thumb.jpg', basename($model['filename']));
                $icon = '';

                // Assign icons based on model type
                if (strpos(strtolower($model['name']), 'angklung') !== false) {
                    $icon = '🎵';
                } elseif (strpos(strtolower($model['name']), 'gamelan') !== false) {
                    $icon = '🥁';
                } elseif (strpos(strtolower($model['name']), 'keris') !== false) {
                    $icon = '⚔️';
                } elseif (strpos(strtolower($model['name']), 'mandau') !== false) {
                    $icon = '🗡️';
                } elseif (strpos(strtolower($model['name']), 'sape') !== false) {
                    $icon = '🎸';
                } elseif (strpos(strtolower($model['name']), 'borobudur') !== false) {
                    $icon = '🏛️';
                } else {
                    $icon = '🏺';
                }
            ?>
            <div class="shelf-item" data-model-path="<?php echo $model['path']; ?>" data-model-name="<?php echo addslashes($model['name']); ?>">
                <div class="shelf-item-icon"><?php echo $icon; ?></div>
                <div class="shelf-item-name"><?php echo $model['name']; ?></div>
                <div class="shelf-item-desc"><?php echo substr($model['description'], 0, 60) . '...'; ?></div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <header class="museum-header">
        <div class="container">
            <h1>RuangKE3 Museum</h1>
            <p>Explore our 3D Collection</p>
        </div>
    </header>

    <main class="museum-main">
        <div class="container">
            <section class="exhibit-section">
                <h2>3D Collection</h2>
                <div class="model-container">
                    <div id="model-viewer">
                        <!-- 3D Model will be loaded here -->
                    </div>
                    <div class="model-controls">
                        <button id="rotate-btn" class="control-btn">Rotate Model</button>
                        <button id="reset-view-btn" class="control-btn">Reset View</button>
                        <button id="open-bookshelf-btn" class="control-btn">Select Artifact</button>
                        <div class="keyboard-hint">
                            <small>Keyboard: R=Rotate, +/- Zoom, 0=Reset, ←→ Navigate</small>
                        </div>
                        <?php if(count($models) > 1): ?>
                        <select id="model-selector" class="control-select">
                            <?php foreach($models as $index => $model): ?>
                                <option value="<?php echo $model['path']; ?>" <?php echo $index === 0 ? 'selected' : ''; ?>><?php echo $model['name']; ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?php endif; ?>
                    </div>
                    <div class="model-info">
                        <h3 id="model-title">Keris Mandau</h3>
                        <p id="model-description">This traditional Dayak weapon represents the cultural heritage of Borneo. The intricate design and craftsmanship showcase the skill of indigenous artisans.</p>

                        <!-- Audio Player Section (for instruments like angklung and gamelan) -->
                        <div id="audio-player-section" style="display: none;">
                            <h4>Listen to the Instrument</h4>
                            <audio id="instrument-audio" controls>
                                <source id="audio-source" src="" type="audio/mpeg">
                                Your browser does not support the audio element.
                            </audio>
                        </div>

                        <!-- AI Guide Section -->
                        <div class="ai-guide-section">
                            <h4>Ask Our AI Guide About This Artifact</h4>
                            <div class="ai-input-group">
                                <input type="text" id="ai-question-input" placeholder="Ask about the history, significance, or craftsmanship...">
                                <button id="ask-ai-btn" class="control-btn">Ask AI</button>
                            </div>
                            <div id="ai-response" class="ai-response-container">
                                <p class="ai-placeholder">Ask questions about this artifact's history, cultural significance, or craftsmanship. Our AI guide will provide detailed information.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <section class="collection-overview">
                <h2>Our Collection</h2>
                <div class="artifact-grid">
                    <?php foreach($models as $model):
                        $imagePath = "images/" . str_replace(['.glb', '.gltf', '.fbx', '.obj'], '-thumb.jpg', basename($model['filename']));
                        $altText = $model['name'] . ' Thumbnail';
                    ?>
                    <div class="artifact-card" onclick="loadModelFromPath('<?php echo $model['path']; ?>', '<?php echo addslashes($model['name']); ?>')">
                        <img src="<?php echo $imagePath; ?>"
                             onerror="handleImageError(this, '<?php echo addslashes($model['name']); ?>');"
                             alt="<?php echo $altText; ?>"
                             loading="lazy">
                        <h3><?php echo $model['name']; ?></h3>
                        <p>3D Artifact</p>
                    </div>
                    <?php endforeach; ?>

                    <?php if(empty($models)): ?>
                    <div class="no-models-message">
                        <p>No 3D models found in the 3D folder.</p>
                    </div>
                    <?php endif; ?>
                </div>
            </section>
        </div>
    </main>

    <footer class="museum-footer">
        <div class="container">
            <p>&copy; 2026 RuangKE3 Museum. All rights reserved.</p>
        </div>
    </footer>

    <script>
        // Pass PHP variables to JavaScript
        const modelsData = <?php echo json_encode($models); ?>;

        // Function to handle image loading errors
        function handleImageError(img, modelName) {
            // First try to create an SVG placeholder with the model name
            try {
                const svgString = `<svg xmlns="http://www.w3.org/2000/svg" width="250" height="200" viewBox="0 0 250 200">
                    <rect width="250" height="200" fill="#D2B48C"/>
                    <text x="50%" y="50%" dominant-baseline="middle" text-anchor="middle" fill="#3E2723" font-size="16" font-family="Arial">${modelName}</text>
                </svg>`;

                // Convert SVG to data URI and set as image source
                const dataUri = 'data:image/svg+xml;utf8,' + encodeURIComponent(svgString);
                img.src = dataUri;
            } catch (e) {
                // If SVG creation fails, fall back to default image
                img.src = 'images/default-thumb.jpg';
                img.alt = modelName + ' (Image not available)';
            }
        }

        // Function to update audio player based on selected model
        function updateAudioPlayer(modelName) {
            const audioSection = document.getElementById('audio-player-section');
            const audioSource = document.getElementById('audio-source');
            const instrumentAudio = document.getElementById('instrument-audio');

            // Convert model name to lowercase for comparison and replace spaces with underscores
            const normalizedModelName = modelName.toLowerCase().replace(/\s+/g, '_');

            // Check if the model is angklung or gamelan
            if (normalizedModelName.includes('angklung') || normalizedModelName.includes('gamelan')) {
                // Set the audio source
                audioSource.src = `musik/${normalizedModelName.split('_')[0]}.mpeg`;
                // Load the new source
                instrumentAudio.load();
                // Show the audio player section
                audioSection.style.display = 'block';
            } else {
                // Hide the audio player section for non-musical instruments
                audioSection.style.display = 'none';
            }
        }

        // Override the updateModelInfo function to include audio player updates
        const originalUpdateModelInfo = window.updateModelInfo;
        window.updateModelInfo = function(title, description) {
            if (originalUpdateModelInfo) {
                originalUpdateModelInfo(title, description);
            } else {
                // Fallback implementation if original function doesn't exist yet
                document.getElementById('model-title').textContent = title;
                document.getElementById('model-description').textContent = description;
            }

            // Update audio player based on the new model
            updateAudioPlayer(title);
        };
    </script>
    <script src="script.js"></script>
</body>
</html>