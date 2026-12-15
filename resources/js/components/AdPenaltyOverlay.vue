<template>
    <audio ref="bgMusicRef" src="/ads/bigshot.mp3" loop crossorigin="anonymous"></audio>

    <Teleport to="body">
        <div v-show="isActive || showWarning" class="fixed inset-0 pointer-events-none overflow-hidden select-none flex items-center justify-center" style="z-index: 2147483647; width: 100vw; height: 100vh;">
            
            <template v-if="isActive">
                <div class="absolute inset-0 bg-[#ff0000]/40 animate-pulse w-screen h-screen"></div>
                
                <div v-for="ad in activeAds" :key="ad.id"
                     class="absolute flex flex-col items-center justify-center text-center will-change-transform"
                     :class="[ad.animationClass, ad.isImage ? '' : 'border-4 shadow-2xl p-4']"
                     :style="{ 
                         top: ad.y + 'vh', 
                         left: ad.x + 'vw', 
                         transform: `rotate(${ad.rotation}deg) scale(${ad.scale})`,
                         backgroundColor: ad.bg, 
                         color: ad.color,
                         borderColor: ad.borderColor,
                         zIndex: ad.zIndex,
                         width: ad.isImage ? '350px' : 'auto'
                     }">
                     
                    <img v-if="ad.isImage" :src="ad.src" class="w-full h-full object-contain pointer-events-none drop-shadow-2xl" />

                    <template v-else>
                        <div class="text-3xl font-black mb-2 uppercase" style="text-shadow: 2px 2px 0px #000; letter-spacing: 1px;">{{ ad.title }}</div>
                        <div class="text-base font-bold animate-pulse">{{ ad.text }}</div>
                        <div v-if="ad.sub" class="text-xs mt-2 bg-black text-white px-2 py-1">{{ ad.sub }}</div>
                    </template>
                </div>
            </template>

            <transition name="fade">
                <div v-if="showWarning" class="absolute inset-0 flex items-center justify-center bg-black/80 backdrop-blur-md w-screen h-screen">
                    <div class="border border-[#ff3333] bg-[#050505] p-8 md:p-12 text-[#ff3333] font-mono text-2xl md:text-4xl uppercase tracking-widest text-center shadow-[0_0_50px_rgba(255,51,51,0.3)]">
                        > Больше не спамь <span class="animate-pulse">_</span>
                    </div>
                </div>
            </transition>

        </div>
    </Teleport>
</template>

<script setup>
import { ref, watch, onUnmounted, onMounted } from 'vue';
import axios from 'axios';

const props = defineProps({
    isActive: Boolean
});

const activeAds = ref([]);
const bgMusicRef = ref(null);
const adImages = ref([]);
const showWarning = ref(false); 

let spawnInterval = null;
let warningTimeout = null;
let audioCtx = null;
let musicSource = null;
let distortionNode = null;
let musicGainNode = null;

const adTemplates = [
    { title: '🎰 КАЗИНО V0ID 🎰', text: 'ВЫ ИГРАЛИ И ВЫИГРАЛИ! ЗАБЕРИ 9,999,999$', bg: '#ffeb3b', color: '#ff0000', borderColor: '#000' },
    { title: '💬 MAX MESSENGER', text: 'СКАЧАТЬ МАХ БЕЗ СМС И РЕГИСТРАЦИИ', bg: '#00f', color: '#fff', borderColor: '#0f0' },
    { title: '🔥 HOT SINGLES 🔥', text: 'ОДИНОКИЕ РОБОТЫ В ТВОЕМ LOCALHOST!', bg: '#ff00ff', color: '#fff', borderColor: '#00ffff' },
    { title: '🚨 VIRUS DETECTED 🚨', text: 'ВАШ ПК ЗАБЛОКИРОВАН ФСБ. ОТПРАВЬТЕ БИТКОИН!', bg: '#f00', color: '#fff', borderColor: '#000' },
    { title: '100% مجاني', text: 'تحميل العاب سيارات عربي 2026 NO VIRUS', bg: '#00ff00', color: '#000', borderColor: '#f00' },
    { title: '💊 УВЕЛИЧИТЬ FPS НА 300%', text: 'ПРОСТО НАМАЖЬТЕ ЭТО НА МАТЕРИНСКУЮ ПЛАТУ...', bg: '#fff', color: '#000', borderColor: '#00f' }
];

const animations = ['animate-bounce', 'animate-pulse', 'animate-spin'];

const makeDistortionCurve = (amount = 100) => {
    const n_samples = 44100;
    const curve = new Float32Array(n_samples);
    const deg = Math.PI / 180;
    for (let i = 0; i < n_samples; ++i) {
        const x = (i * 2) / n_samples - 1;
        curve[i] = ((3 + amount) * x * 20 * deg) / (Math.PI + amount * Math.abs(x));
    }
    return curve;
};

const spawnAd = () => {
    if (activeAds.value.length > 40) {
        activeAds.value.shift(); 
    }
    
    const spawnImage = Math.random() > 0.5 && adImages.value.length > 0;
    let adData = {};

    if (spawnImage) {
        adData = { 
            isImage: true, 
            src: adImages.value[Math.floor(Math.random() * adImages.value.length)], 
            bg: 'transparent', 
            borderColor: 'transparent' 
        };
    } else {
        adData = { isImage: false, ...adTemplates[Math.floor(Math.random() * adTemplates.length)] };
    }

    activeAds.value.push({
        id: Date.now() + Math.random(),
        ...adData,
        x: Math.random() * 70, 
        y: Math.random() * 70,
        rotation: (Math.random() - 0.5) * 80, 
        scale: Math.random() * 0.7 + 0.8, 
        zIndex: Math.floor(Math.random() * 100),
        animationClass: animations[Math.floor(Math.random() * animations.length)]
    });
};

const startChaos = () => {
    stopChaos(); 
    showWarning.value = false; 
    
    if (!audioCtx) {
        audioCtx = new (window.AudioContext || window.webkitAudioContext)();
    }
    
    if (audioCtx.state === 'suspended') {
        audioCtx.resume();
    }

    if (bgMusicRef.value && !musicSource) {
        try {
            musicSource = audioCtx.createMediaElementSource(bgMusicRef.value);
            distortionNode = audioCtx.createWaveShaper();
            musicGainNode = audioCtx.createGain();

            distortionNode.curve = makeDistortionCurve(150);
            distortionNode.oversample = '4x';
            musicGainNode.gain.setValueAtTime(8.0, audioCtx.currentTime);

            musicSource.connect(distortionNode);
            distortionNode.connect(musicGainNode);
            musicGainNode.connect(audioCtx.destination);
        } catch (e) {
            console.error('Audio hook error:', e);
        }
    }

    if (bgMusicRef.value) {
        bgMusicRef.value.currentTime = 0;
        const playPromise = bgMusicRef.value.play();
        if (playPromise !== undefined) {
            playPromise.catch(e => {
                if (e.name !== 'AbortError') console.warn("Autoplay blocked:", e);
            });
        }
    }

    spawnInterval = setInterval(spawnAd, 150); 
};

const stopChaos = () => {
    if (spawnInterval) clearInterval(spawnInterval);
    spawnInterval = null;
    
    if (warningTimeout) clearTimeout(warningTimeout);
    
    activeAds.value = [];
    
    if (bgMusicRef.value) {
        bgMusicRef.value.pause();
        bgMusicRef.value.currentTime = 0;
    }

    if (audioCtx && audioCtx.state === 'running') {
        audioCtx.suspend();
    }
};

onMounted(async () => {
    try {
        const response = await axios.get('/api/ads/list');
        if (Array.isArray(response.data)) {
            adImages.value = response.data;
        }
    } catch (e) {
        console.error('Failed to load ad images from API');
    }
});

watch(() => props.isActive, (newVal, oldVal) => {
    if (newVal) {
        startChaos();
    } else if (!newVal && oldVal) {
        stopChaos();
        showWarning.value = true;
        warningTimeout = setTimeout(() => {
            showWarning.value = false;
        }, 3000);
    }
});

onUnmounted(() => stopChaos());
</script>

<style scoped>
.fade-enter-active,
.fade-leave-active {
    transition: opacity 0.5s ease;
}
.fade-enter-from,
.fade-leave-to {
    opacity: 0;
}
</style>