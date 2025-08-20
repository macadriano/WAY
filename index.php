<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reconocimiento de Voz</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .container {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            padding: 40px;
            max-width: 600px;
            width: 100%;
            text-align: center;
        }

        h1 {
            color: #333;
            margin-bottom: 30px;
            font-size: 2.5em;
            font-weight: 300;
        }

        .mic-button {
            background: linear-gradient(45deg, #ff6b6b, #ee5a24);
            border: none;
            border-radius: 50%;
            width: 100px;
            height: 100px;
            margin: 20px auto;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 10px 20px rgba(0,0,0,0.2);
        }

        .mic-button:hover {
            transform: scale(1.1);
            box-shadow: 0 15px 30px rgba(0,0,0,0.3);
        }

        .mic-button:active {
            transform: scale(0.95);
        }

        .mic-button.recording {
            background: linear-gradient(45deg, #ff4757, #c44569);
            animation: pulse 1.5s infinite;
        }

        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.05); }
            100% { transform: scale(1); }
        }

        .mic-icon {
            font-size: 40px;
            color: white;
        }

        .status {
            margin: 20px 0;
            padding: 10px;
            border-radius: 10px;
            font-weight: 500;
        }

        .status.ready {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .status.recording {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .status.error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .transcript-container {
            margin-top: 30px;
        }

        .transcript-label {
            display: block;
            margin-bottom: 10px;
            color: #555;
            font-weight: 500;
            text-align: left;
        }

        .transcript-box {
            width: 100%;
            min-height: 150px;
            padding: 20px;
            border: 2px solid #e0e0e0;
            border-radius: 15px;
            font-size: 16px;
            line-height: 1.6;
            resize: vertical;
            background: #fafafa;
            transition: border-color 0.3s ease;
        }

        .transcript-box:focus {
            outline: none;
            border-color: #667eea;
            background: white;
        }

        .controls {
            margin-top: 20px;
            display: flex;
            gap: 15px;
            justify-content: center;
            flex-wrap: wrap;
        }

        .btn {
            padding: 12px 24px;
            border: none;
            border-radius: 25px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 500;
            transition: all 0.3s ease;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .btn-clear {
            background: #6c757d;
            color: white;
        }

        .btn-clear:hover {
            background: #5a6268;
            transform: translateY(-2px);
        }

        .btn-copy {
            background: #28a745;
            color: white;
        }

        .btn-copy:hover {
            background: #218838;
            transform: translateY(-2px);
        }

        .btn:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none;
        }

        @media (max-width: 768px) {
            .container {
                padding: 20px;
                margin: 10px;
            }
            
            h1 {
                font-size: 2em;
            }
            
            .mic-button {
                width: 80px;
                height: 80px;
            }
            
            .mic-icon {
                font-size: 30px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🎤 Reconocimiento de Voz</h1>
        
        <button id="micButton" class="mic-button" title="Haz clic para hablar">
            <span class="mic-icon">🎤</span>
        </button>
        
        <div id="status" class="status ready">
            Micrófono listo. Haz clic en el botón para comenzar a hablar.
        </div>
        
        <div class="transcript-container">
            <label for="transcriptBox" class="transcript-label">
                Transcripción en tiempo real:
            </label>
            <textarea 
                id="transcriptBox" 
                class="transcript-box" 
                placeholder="La transcripción aparecerá aquí..."
                readonly
            ></textarea>
        </div>
        
        <div class="controls">
            <button id="clearBtn" class="btn btn-clear">Limpiar</button>
            <button id="copyBtn" class="btn btn-copy">Copiar Texto</button>
        </div>
    </div>

    <script>
        class VoiceRecognition {
            constructor() {
                this.recognition = null;
                this.isRecording = false;
                this.transcript = '';
                
                this.initializeElements();
                this.initializeRecognition();
                this.bindEvents();
            }

            initializeElements() {
                this.micButton = document.getElementById('micButton');
                this.status = document.getElementById('status');
                this.transcriptBox = document.getElementById('transcriptBox');
                this.clearBtn = document.getElementById('clearBtn');
                this.copyBtn = document.getElementById('copyBtn');
            }

            initializeRecognition() {
                // Verificar si el navegador soporta reconocimiento de voz
                if (!('webkitSpeechRecognition' in window) && !('SpeechRecognition' in window)) {
                    this.showError('Tu navegador no soporta reconocimiento de voz.');
                    this.micButton.disabled = true;
                    return;
                }

                // Crear instancia de reconocimiento
                const SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;
                this.recognition = new SpeechRecognition();
                
                // Configurar opciones
                this.recognition.continuous = true;
                this.recognition.interimResults = true;
                this.recognition.lang = 'es-ES'; // Español de España
                
                // Eventos del reconocimiento
                this.recognition.onstart = () => this.onRecognitionStart();
                this.recognition.onresult = (event) => this.onRecognitionResult(event);
                this.recognition.onerror = (event) => this.onRecognitionError(event);
                this.recognition.onend = () => this.onRecognitionEnd();
            }

            bindEvents() {
                this.micButton.addEventListener('click', () => this.toggleRecording());
                this.clearBtn.addEventListener('click', () => this.clearTranscript());
                this.copyBtn.addEventListener('click', () => this.copyTranscript());
            }

            toggleRecording() {
                if (this.isRecording) {
                    this.stopRecording();
                } else {
                    this.startRecording();
                }
            }

            startRecording() {
                try {
                    this.recognition.start();
                    this.isRecording = true;
                    this.updateUI();
                } catch (error) {
                    console.error('Error al iniciar el reconocimiento:', error);
                    this.showError('Error al iniciar el reconocimiento de voz.');
                }
            }

            stopRecording() {
                try {
                    this.recognition.stop();
                    this.isRecording = false;
                    this.updateUI();
                } catch (error) {
                    console.error('Error al detener el reconocimiento:', error);
                }
            }

            onRecognitionStart() {
                this.isRecording = true;
                this.updateUI();
                this.showStatus('Escuchando... Habla ahora.', 'recording');
            }

            onRecognitionResult(event) {
                let interimTranscript = '';
                let finalTranscript = '';

                for (let i = event.resultIndex; i < event.results.length; i++) {
                    const transcript = event.results[i][0].transcript;
                    if (event.results[i].isFinal) {
                        finalTranscript += transcript + ' ';
                    } else {
                        interimTranscript += transcript;
                    }
                }

                this.transcript += finalTranscript;
                this.transcriptBox.value = this.transcript + interimTranscript;
                
                // Auto-scroll al final
                this.transcriptBox.scrollTop = this.transcriptBox.scrollHeight;
            }

            onRecognitionError(event) {
                console.error('Error de reconocimiento:', event.error);
                
                let errorMessage = 'Error en el reconocimiento de voz.';
                switch (event.error) {
                    case 'no-speech':
                        errorMessage = 'No se detectó voz. Intenta hablar más cerca del micrófono.';
                        break;
                    case 'audio-capture':
                        errorMessage = 'Error al capturar audio. Verifica los permisos del micrófono.';
                        break;
                    case 'not-allowed':
                        errorMessage = 'Permiso denegado para acceder al micrófono.';
                        break;
                    case 'network':
                        errorMessage = 'Error de red. Verifica tu conexión a internet.';
                        break;
                }
                
                this.showError(errorMessage);
                this.isRecording = false;
                this.updateUI();
            }

            onRecognitionEnd() {
                this.isRecording = false;
                this.updateUI();
                this.showStatus('Reconocimiento detenido. Haz clic para continuar.', 'ready');
            }

            updateUI() {
                if (this.isRecording) {
                    this.micButton.classList.add('recording');
                    this.micButton.title = 'Haz clic para detener';
                    this.micButton.querySelector('.mic-icon').textContent = '⏹️';
                } else {
                    this.micButton.classList.remove('recording');
                    this.micButton.title = 'Haz clic para hablar';
                    this.micButton.querySelector('.mic-icon').textContent = '🎤';
                }
            }

            showStatus(message, type) {
                this.status.textContent = message;
                this.status.className = `status ${type}`;
            }

            showError(message) {
                this.showStatus(message, 'error');
            }

            clearTranscript() {
                this.transcript = '';
                this.transcriptBox.value = '';
                this.showStatus('Texto limpiado. Haz clic en el micrófono para comenzar.', 'ready');
            }

            async copyTranscript() {
                if (!this.transcript) {
                    this.showStatus('No hay texto para copiar.', 'error');
                    return;
                }

                try {
                    await navigator.clipboard.writeText(this.transcript);
                    this.showStatus('Texto copiado al portapapeles!', 'ready');
                    
                    // Restaurar mensaje después de 2 segundos
                    setTimeout(() => {
                        this.showStatus('Micrófono listo. Haz clic en el botón para comenzar a hablar.', 'ready');
                    }, 2000);
                } catch (error) {
                    console.error('Error al copiar:', error);
                    this.showStatus('Error al copiar el texto.', 'error');
                }
            }
        }

        // Inicializar la aplicación cuando se cargue la página
        document.addEventListener('DOMContentLoaded', () => {
            new VoiceRecognition();
        });
    </script>
</body>
</html>