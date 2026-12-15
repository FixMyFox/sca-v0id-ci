<template>
    <transition name="slide-down">
        <div v-show="audioStore.currentUrl" class="fixed top-0 left-0 w-full h-12 bg-[#050505]/95 backdrop-blur-md border-b border-[#333] z-[9999] flex items-center font-mono uppercase text-sm selection:bg-transparent">
            
            <canvas ref="canvasRef" class="absolute inset-0 w-full h-full opacity-60 pointer-events-none z-0"></canvas>
            
            <div class="relative z-10 flex items-center gap-3 w-full px-4 h-full">
                
                <button @click="togglePlay" class="text-white hover:text-[#aaa] w-10 shrink-0 transition-colors text-center">
                    {{ audioStore.isPlaying ? '[||]' : '[>]' }}
                </button>
                
                <div class="flex-1 truncate text-[#aaa] text-xs mr-4 dossier-text">
                    > STREAMING: <span class="text-[#eee]">{{ audioStore.currentName }}</span>
                </div>

                <div class="flex items-center gap-2 shrink-0 group">
                    <span class="text-[#555] text-xs transition-colors group-hover:text-white">VOL_</span>
                    <input type="range" min="0" max="1" step="0.01" 
                           :value="audioStore.volume" 
                           @input="handleVolumeInput"
                           class="cyber-range w-20 h-1 bg-[#222] appearance-none cursor-pointer outline-none">
                </div>

                <button @click="closePlayer" class="text-[#ff3333] hover:text-white transition-colors shrink-0 ml-2">
                    [X]
                </button>
            </div>

            <audio ref="audioRef" :src="audioStore.currentUrl" 
                   crossorigin="anonymous" 
                   @ended="audioStore.isPlaying = false"
                   @play="audioStore.isPlaying = true"
                   @pause="audioStore.isPlaying = false">
            </audio>
        </div>
    </transition>
</template>

<script setup>
import { ref, watch, onMounted, onUnmounted, nextTick } from 'vue';
import { useAudioStore } from '../stores/audio';

const audioStore = useAudioStore();
const audioRef = ref(null);
const canvasRef = ref(null);

let audioContext = null;
let analyser = null;
let source = null;
let animationId = null;

// Инициализация графики и аудиоанализа
const initVisualizer = () => {
    nextTick(() => {
        if (!canvasRef.value || !audioRef.value) return;
        
        const canvas = canvasRef.value;
        const ctx = canvas.getContext('2d');
        canvas.width = canvas.offsetWidth;
        canvas.height = canvas.offsetHeight;
        if (!audioContext) {
            audioContext = new (window.AudioContext || window.webkitAudioContext)();
            analyser = audioContext.createAnalyser();
            try {
                source = audioContext.createMediaElementSource(audioRef.value);
                source.connect(analyser);
                analyser.connect(audioContext.destination);
            } catch (e) {
                console.error('SYS_ERR: Не удалось перехватить аудиопоток для визуализации.', e);
                return; 
            }
            
            analyser.fftSize = 128;
        }
        
        if (audioContext.state === 'suspended') {
            audioContext.resume();
        }

        drawVisualizer(canvas, ctx);
    });
};

const drawVisualizer = (canvas, ctx) => {
    if (!analyser) return;

    const bufferLength = analyser.frequencyBinCount;
    const dataArray = new Uint8Array(bufferLength);

    const draw = () => {
        animationId = requestAnimationFrame(draw);
        analyser.getByteFrequencyData(dataArray);

        ctx.clearRect(0, 0, canvas.width, canvas.height);
        
        // Делаем столбики шире
        const barWidth = (canvas.width / bufferLength);
        let x = 0;

        for (let i = 0; i < bufferLength; i++) {
            const barHeight = (dataArray[i] / 255) * canvas.height;
            const alpha = (dataArray[i] / 255) * 0.8; 
            ctx.fillStyle = `rgba(255, 255, 255, ${alpha})`;
            ctx.fillRect(x, canvas.height - barHeight, barWidth - 2, barHeight);
            
            x += barWidth;
        }
    };
    draw();
};

// ОБРАБОТЧИКИ НАБЛЮДЕНИЯ (WATCHERS)

// синхронизируем стор и тег <audio>
watch(() => audioStore.volume, (newVolume) => {
    if (audioRef.value) audioRef.value.volume = newVolume;
}, { immediate: true });

//смена трека или Play/Pause
watch(() => audioStore.isPlaying, (isPlaying) => {
    if (!audioRef.value) return;
    if (isPlaying) {
        initVisualizer(); //переинициализация при каждом Play
        audioRef.value.play();
    } else {
        audioRef.value.pause();
    }
});

watch(() => audioStore.currentUrl, (newUrl) => {
    if (newUrl) {
        // даем браузеру время загрузить аудио, затем запускаем
        setTimeout(() => {
            initVisualizer();
            audioRef.value.play();
            audioStore.isPlaying = true;
        }, 100);
    }
});

const handleVolumeInput = (e) => {
    audioStore.setVolume(parseFloat(e.target.value));
};

const togglePlay = () => {
    audioStore.isPlaying = !audioStore.isPlaying;
};

const closePlayer = () => {
    if (animationId) cancelAnimationFrame(animationId);
    audioStore.close();
};

onMounted(() => {
    if (audioRef.value) audioRef.value.volume = audioStore.volume;
});

onUnmounted(() => {
    if (animationId) cancelAnimationFrame(animationId);
});
</script>

<style scoped>
/* Анимация панели */
.slide-down-enter-active,
.slide-down-leave-active {
    transition: all 0.5s cubic-bezier(0.16, 1, 0.3, 1);
}
.slide-down-enter-from,
.slide-down-leave-to {
    transform: translateY(-100%);
    opacity: 0;
}

/* ползунок громкости */
.cyber-range::-webkit-slider-runnable-track {
    background: #1a1a1a;
    height: 3px;
    border: 1px solid #333;
}

.cyber-range::-webkit-slider-thumb {
    appearance: none;
    width: 10px;
    height: 10px;
    background: #555;
    margin-top: -4px;
    transition: background 0.3s, box-shadow 0.3s;
}

.cyber-range:hover::-webkit-slider-thumb {
    background: #fff;
    box-shadow: 0 0 5px rgba(255, 255, 255, 0.5);
}

/* Для Firefox */
.cyber-range::-moz-range-track {
    background: #1a1a1a;
    height: 3px;
    border: 1px solid #333;
}
.cyber-range::-moz-range-thumb {
    width: 10px;
    height: 10px;
    background: #555;
    border: none;
    border-radius: 0;
}
.cyber-range:hover::-moz-range-thumb {
    background: #fff;
}

/* обводка названия трека */
.dossier-text {
    text-shadow: 
        -1px -1px 0 #000,
         1px -1px 0 #000,
        -1px  1px 0 #000,
         1px  1px 0 #000;
}
</style>