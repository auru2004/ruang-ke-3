// Initialize Three.js scene
let scene, camera, renderer, controls, model;
let rotateModel = false;
let currentModelIndex = 0;

// Initialize the 3D viewer when the page loads
document.addEventListener('DOMContentLoaded', function() {
    // Initialize loading screen
    initLoadingScreen();

    // Small delay to ensure DOM is fully rendered
    setTimeout(init, 100);

    // Initialize audio player for the default model
    setTimeout(function() {
        const defaultTitle = document.getElementById('model-title').textContent;
        updateAudioPlayer(defaultTitle);
    }, 500);
});

function initLoadingScreen() {
    const loadingScreen = document.getElementById('loadingScreen');
    const doorLeft = document.getElementById('doorLeft');
    const doorRight = document.getElementById('doorRight');
    const loadingContent = document.getElementById('loadingContent');

    // Simulate loading progress
    let progress = 0;
    const interval = setInterval(() => {
        progress += Math.random() * 10;
        if (progress >= 100) {
            progress = 100;
            clearInterval(interval);

            // After loading is complete, start the door opening animation
            setTimeout(() => {
                // Add the 'open' class to doors to trigger the animation
                doorLeft.classList.add('open');
                doorRight.classList.add('open');

                // Hide the loading content
                loadingContent.classList.add('hidden');

                // After the door animation completes, hide the loading screen
                setTimeout(() => {
                    loadingScreen.classList.add('hidden');

                    // Show the bookshelf interface after a short delay
                    setTimeout(showBookshelf, 500);
                }, 1500);
            }, 500);
        }
    }, 100);
}

function showBookshelf() {
    const bookshelfContainer = document.getElementById('bookshelfContainer');
    bookshelfContainer.classList.add('visible');

    // Add event listeners for shelf items
    const shelfItems = document.querySelectorAll('.shelf-item');
    shelfItems.forEach(item => {
        item.addEventListener('click', function() {
            const modelPath = this.getAttribute('data-model-path');
            const modelName = this.getAttribute('data-model-name');

            // Load the selected model
            loadModelFromPath(modelPath, modelName);

            // Close the bookshelf
            closeBookshelfInterface();
        });
    });

    // Add event listener for the close button
    document.getElementById('closeBookshelf').addEventListener('click', closeBookshelfInterface);

    // Add event listener for the open bookshelf button
    document.getElementById('open-bookshelf-btn').addEventListener('click', function() {
        bookshelfContainer.classList.add('visible');
    });
}

function closeBookshelfInterface() {
    const bookshelfContainer = document.getElementById('bookshelfContainer');
    bookshelfContainer.classList.remove('visible');
}

function init() {
    // Create scene
    scene = new THREE.Scene();
    scene.background = new THREE.Color(0xf9f3e9); // Light tan background
    scene.fog = new THREE.Fog(0xf9f3e9, 10, 20);

    // Create camera
    const container = document.getElementById('model-viewer');
    // Ensure container is rendered before getting its dimensions
    camera = new THREE.PerspectiveCamera(75, container.clientWidth / container.clientHeight, 0.1, 1000);
    camera.position.z = 5;

    // Create renderer
    renderer = new THREE.WebGLRenderer({ antialias: true });
    // Check if WebGL is supported
    if (!renderer.capabilities.isWebGL2Supported) {
        console.warn('WebGL2 not supported, falling back to WebGL1');
    }
    renderer.setSize(container.clientWidth, container.clientHeight);
    renderer.setPixelRatio(window.devicePixelRatio);
    // Clear any existing content in the container before appending
    container.innerHTML = '';
    container.appendChild(renderer.domElement);

    // Add lights
    const ambientLight = new THREE.AmbientLight(0xffffff, 0.6);
    scene.add(ambientLight);

    const directionalLight = new THREE.DirectionalLight(0xffffff, 0.8);
    directionalLight.position.set(1, 1, 1);
    scene.add(directionalLight);

    const backLight = new THREE.DirectionalLight(0xffffff, 0.4);
    backLight.position.set(-1, -1, -1);
    scene.add(backLight);

    // Add orbit controls
    controls = new THREE.OrbitControls(camera, renderer.domElement);
    controls.enableDamping = true;
    controls.dampingFactor = 0.05;
    controls.screenSpacePanning = false;
    controls.minDistance = 2;
    controls.maxDistance = 10;

    // Load the 3D model
    loadModel();

    // Add event listeners for buttons
    document.getElementById('rotate-btn').addEventListener('click', toggleRotation);
    document.getElementById('reset-view-btn').addEventListener('click', resetView);

    // Add event listener for model selector if it exists
    const modelSelector = document.getElementById('model-selector');
    if (modelSelector) {
        modelSelector.addEventListener('change', function() {
            const selectedIndex = Array.from(modelSelector.options).indexOf(modelSelector.selectedOptions[0]);
            loadModelFromPath(modelsData[selectedIndex].path, modelsData[selectedIndex].name);
            currentModelIndex = selectedIndex;
        });
    }

    // Handle window resize
    window.addEventListener('resize', onWindowResize);

    // Start animation loop
    animate();

    // Trigger animations after a delay
    setTimeout(triggerAnimations, 500);
}

function triggerAnimations() {
    // Add animate class to elements to trigger CSS animations
    const elements = document.querySelectorAll('.museum-header h1, .museum-header p, .museum-main, .exhibit-section h2, .model-container, .keyboard-hint, .model-info h3, .model-info p, .collection-overview h2, .museum-footer');
    elements.forEach((el, index) => {
        setTimeout(() => {
            el.classList.add('animate');
        }, index * 200);
    });

    // Animate artifact cards with staggered delays
    const artifactCards = document.querySelectorAll('.artifact-card');
    artifactCards.forEach((card, index) => {
        setTimeout(() => {
            card.classList.add('animate');
        }, 1000 + index * 100);
    });
}

function loadModel() {
    // Load the first available model or default to mandau
    let modelPath = '3d/mandau.glb';
    if (typeof modelsData !== 'undefined' && modelsData.length > 0) {
        modelPath = modelsData[0].path;
        const firstModel = modelsData[0];
        updateModelInfo(firstModel.name, firstModel.description);
        currentModelIndex = 0;
    } else {
        updateModelInfo('Keris Mandau', 'This traditional Dayak weapon represents the cultural heritage of Borneo. The intricate design and craftsmanship showcase the skill of indigenous artisans.');
    }

    loadModelFromPath(modelPath);
}

function loadModelFromPath(path, modelName = null) {
    const loader = new THREE.GLTFLoader();

    // Show loading indicator
    showLoadingIndicator();

    // Find the model data to get the description
    let modelDescription = 'Traditional Indonesian artifact with cultural significance.';
    if (typeof modelsData !== 'undefined' && modelsData.length > 0) {
        const modelObj = modelsData.find(m => m.path === path);
        if (modelObj) {
            modelName = modelObj.name || modelName;
            modelDescription = modelObj.description || modelDescription;

            // Update current model index
            currentModelIndex = modelsData.indexOf(modelObj);
        }
    }

    // Load the model from the specified path
    loader.load(
        path,
        function(gltf) {
            // Remove any existing model
            if (model) {
                scene.remove(model);
            }

            model = gltf.scene;
            scene.add(model);

            // Compute bounding box to center and scale the model properly
            const box = new THREE.Box3().setFromObject(model);
            const center = box.getCenter(new THREE.Vector3());
            const size = box.getSize(new THREE.Vector3());

            // Center the model
            model.position.sub(center);

            // Determine the largest dimension to normalize the model size
            const maxSize = Math.max(size.x, size.y, size.z);
            const targetSize = 2; // Target size for all models
            const scaleFactor = targetSize / maxSize;

            // Apply scaling to ensure consistent viewing experience
            model.scale.set(scaleFactor, scaleFactor, scaleFactor);

            // Adjust camera position based on the normalized model size
            camera.position.z = targetSize * 2; // Standard distance for normalized models
            controls.update();

            // Hide loading indicator
            hideLoadingIndicator();

            // Update model info
            updateModelInfo(modelName, modelDescription);

            // Add subtle floating animation to the model
            addModelAnimation();
        },
        function(xhr) {
            // Progress callback
            const percentComplete = (xhr.loaded / xhr.total) * 100;
            updateLoadingProgress(Math.round(percentComplete));
        },
        function(error) {
            console.error('An error happened while loading the model:', error);
            // Hide loading indicator and show error
            hideLoadingIndicator();

            // Display error message to user
            const errorMessage = document.createElement('div');
            errorMessage.style.cssText = 'color: red; text-align: center; padding: 20px; font-size: 18px;';
            errorMessage.innerHTML = 'Failed to load 3D model. Please check the file path.';
            document.getElementById('model-viewer').appendChild(errorMessage);
        }
    );
}

// Global function to be called from HTML
window.loadModelFromPath = loadModelFromPath;

function updateModelInfo(title, description) {
    // Add fade out/in animation for smooth transitions
    const titleEl = document.getElementById('model-title');
    const descEl = document.getElementById('model-description');

    titleEl.style.opacity = 0;
    descEl.style.opacity = 0;

    setTimeout(() => {
        document.getElementById('model-title').textContent = title;
        document.getElementById('model-description').textContent = description;

        titleEl.style.transition = 'opacity 0.5s ease';
        descEl.style.transition = 'opacity 0.5s ease';
        titleEl.style.opacity = 1;
        descEl.style.opacity = 1;

        // Update audio player based on the selected model
        updateAudioPlayer(title);

        // Clear AI response when model changes
        const aiResponseContainer = document.getElementById('ai-response');
        if (aiResponseContainer) {
            aiResponseContainer.innerHTML = '<p class="ai-placeholder">Ask questions about this artifact\'s history, cultural significance, or craftsmanship. Our AI guide will provide detailed information.</p>';
        }
    }, 300);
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
        // Set the audio source based on the instrument
        if (normalizedModelName.includes('angklung')) {
            audioSource.src = 'musik/angklung.mpeg';
        } else if (normalizedModelName.includes('gamelan')) {
            audioSource.src = 'musik/gamelan.mpeg';
        }

        // Load the new source
        instrumentAudio.load();

        // Show the audio player section
        audioSection.style.display = 'block';
    } else {
        // Hide the audio player section for non-musical instruments
        audioSection.style.display = 'none';
    }
}

function showLoadingIndicator() {
    const container = document.getElementById('model-viewer');
    let loader = document.getElementById('loading-indicator');

    if (!loader) {
        loader = document.createElement('div');
        loader.id = 'loading-indicator';
        loader.style.cssText = `
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            background: rgba(0, 0, 0, 0.7);
            color: white;
            padding: 20px 40px;
            border-radius: 10px;
            z-index: 100;
            font-size: 18px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        `;
        loader.innerHTML = '<div class="loading-spinner"></div> Loading 3D Model... <span id="progress-text">0%</span>';
        container.appendChild(loader);
    } else {
        loader.style.display = 'flex';
        document.getElementById('progress-text').textContent = '0%';
    }
}

function updateLoadingProgress(percent) {
    const progressText = document.getElementById('progress-text');
    if (progressText) {
        progressText.textContent = percent + '%';
    }
}

function hideLoadingIndicator() {
    const loader = document.getElementById('loading-indicator');
    if (loader) {
        loader.style.display = 'none';
    }
}

function toggleRotation() {
    rotateModel = !rotateModel;
    const button = document.getElementById('rotate-btn');
    button.textContent = rotateModel ? 'Stop Rotation' : 'Rotate Model';

    // Change button style based on state
    if (rotateModel) {
        button.style.backgroundColor = '#CD5C5C'; // Reddish when rotating
    } else {
        button.style.backgroundColor = '';
    }
}

function resetView() {
    if (model) {
        // Reset model rotation
        model.rotation.x = 0;
        model.rotation.y = 0;
        model.rotation.z = 0;
    }

    // Reset camera position
    camera.position.set(0, 0, 5);
    camera.lookAt(0, 0, 0);
    controls.reset();

    // Stop rotation if it was active
    if (rotateModel) {
        rotateModel = false;
        document.getElementById('rotate-btn').textContent = 'Rotate Model';
        document.getElementById('rotate-btn').style.backgroundColor = '';
    }
}

// Additional interactive functions
function zoomIn() {
    camera.position.z *= 0.8;
}

function zoomOut() {
    camera.position.z *= 1.2;
}

// Add subtle animation to the model
function addModelAnimation() {
    if (!model) return;

    // Create a subtle floating animation
    let floatDirection = 1;
    let floatAmount = 0.05;

    function floatModel() {
        if (model) {
            model.position.y += floatAmount * floatDirection * 0.01;
            if (Math.abs(model.position.y) > 0.05) {
                floatDirection *= -1;
            }
        }
        requestAnimationFrame(floatModel);
    }

    floatModel();
}

// Add keyboard shortcuts
document.addEventListener('keydown', function(event) {
    switch(event.key) {
        case 'r':
        case 'R':
            toggleRotation();
            break;
        case '+':
        case '=':
            zoomIn();
            break;
        case '-':
            zoomOut();
            break;
        case '0':
            resetView();
            break;
        case 'ArrowRight':
            // Navigate to next model
            if (modelsData && modelsData.length > 0) {
                currentModelIndex = (currentModelIndex + 1) % modelsData.length;
                loadModelFromPath(modelsData[currentModelIndex].path, modelsData[currentModelIndex].name);

                // Update selector if it exists
                const modelSelector = document.getElementById('model-selector');
                if (modelSelector) {
                    modelSelector.selectedIndex = currentModelIndex;
                }
            }
            break;
        case 'ArrowLeft':
            // Navigate to previous model
            if (modelsData && modelsData.length > 0) {
                currentModelIndex = (currentModelIndex - 1 + modelsData.length) % modelsData.length;
                loadModelFromPath(modelsData[currentModelIndex].path, modelsData[currentModelIndex].name);

                // Update selector if it exists
                const modelSelector = document.getElementById('model-selector');
                if (modelSelector) {
                    modelSelector.selectedIndex = currentModelIndex;
                }
            }
            break;
    }
});

function onWindowResize() {
    const container = document.getElementById('model-viewer');
    if (container) {
        camera.aspect = container.clientWidth / container.clientHeight;
        camera.updateProjectionMatrix();
        renderer.setSize(container.clientWidth, container.clientHeight);
    }
}

function animate() {
    requestAnimationFrame(animate);

    if (rotateModel && model) {
        model.rotation.y += 0.01;
    }

    controls.update();
    renderer.render(scene, camera);
}

// AI Guide functionality
document.addEventListener('DOMContentLoaded', function() {
    const aiQuestionInput = document.getElementById('ai-question-input');
    const askAiBtn = document.getElementById('ask-ai-btn');
    const aiResponseContainer = document.getElementById('ai-response');

    // Function to ask the AI about the current model
    async function askAI() {
        const question = aiQuestionInput.value.trim();
        if (!question) {
            alert('Please enter a question');
            return;
        }

        // Get current model name
        const currentModelName = document.getElementById('model-title').textContent;

        // Show loading state
        aiResponseContainer.innerHTML = '<div class="ai-loading">Processing your question...</div>';

        try {
            console.log('Sending request to API:', {
                question: question,
                artifact: currentModelName
            });

            const response = await fetch('api/groq_handler.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    question: question,
                    artifact: currentModelName
                })
            });

            console.log('API response status:', response.status);

            const data = await response.json();
            console.log('API response data:', data);

            if (data.success) {
                aiResponseContainer.innerHTML = `<div class="ai-answer">${data.answer}</div>`;
            } else {
                aiResponseContainer.innerHTML = `<div class="ai-error">API Error: ${data.error}</div>`;
            }
        } catch (error) {
            console.error('Error in AI function:', error);
            aiResponseContainer.innerHTML = `<div class="ai-error">Network error: ${error.message}</div>`;
        }
    }

    // Event listeners for AI guide
    if (askAiBtn) {
        askAiBtn.addEventListener('click', askAI);
    }

    if (aiQuestionInput) {
        aiQuestionInput.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                askAI();
            }
        });
    }
});