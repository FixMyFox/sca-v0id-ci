    <template>
    <div class="h-screen w-full flex bg-[#010101] text-white font-mono uppercase overflow-hidden relative selection:bg-white selection:text-black text-base font-bold">
        
        <div v-show="isAppLoading" class="fixed inset-0 z-[9999] overflow-hidden pointer-events-none">
            <canvas ref="loaderCanvas" class="absolute inset-0 w-full h-full"></canvas>
        </div>

        <canvas ref="glCanvasBack" class="fixed inset-0 w-full h-full z-0"></canvas>

        <div class="relative flex-1 flex z-20 w-full h-full min-h-0 overflow-hidden">
            
            <div class="w-1/3 max-sm:fixed max-sm:inset-0 max-sm:z-40 max-sm:w-full max-w-sm border-r border-[#222] flex flex-col z-10 bg-black/50 min-h-0">
                
                <div class="p-4 border-b border-[#222] flex justify-between items-center text-[#555] shrink-0">
                    <div class="flex items-center gap-3 cursor-pointer hover:text-white transition-colors" @click="isProfileOpen = true">
                        <div class="w-8 h-8 border border-[#222] flex items-center justify-center overflow-hidden isolated-element">
                            <img v-if="authStore.user?.avatar_path" :src="`/storage/${authStore.user.avatar_path}`" class="w-full h-full object-cover grayscale hover:grayscale-0 transition-all duration-300">
                            <span v-else class="text-white">{{ authStore.user?.name?.charAt(0) || 'U' }}</span>
                        </div>
                        <div class="text-white truncate max-w-[120px]">{{ authStore.user?.name || 'UNKNOWN' }}</div>
                    </div>
                    <button @click="logout" class="hover:text-white transition-colors">[ EXIT ]</button>
                </div>
                
                <div class="p-4 border-b border-[#222] space-y-3 shrink-0">
                    <div class="text-[#555] text-xs">> INIT_NEW_NODE</div>
                    <div class="flex gap-2">
                        <button 
                            @click="newRoomType = newRoomType === 'public' ? 'private' : 'public'"
                            class="text-xs px-2 border hover:text-white transition-colors uppercase shrink-0"
                            :class="newRoomType === 'private' ? 'text-[#ff3333] border-[#ff3333]' : 'text-[#555] border-[#333] hover:border-[#555]'"
                        >
                            [{{ newRoomType === 'public' ? 'PUB' : 'SEC' }}]
                        </button>
                        <input v-model="newRoomName" @keydown.enter="createNewRoom" type="text" placeholder="NODE_NAME..." class="flex-1 min-w-0 bg-transparent border-b border-[#333] focus:border-[#555] px-1 py-1 outline-none text-white placeholder-[#333] transition-colors text-sm">
                        <button @click="createNewRoom" class="text-[#555] hover:text-white transition-colors px-2 shrink-0">[ + ]</button>
                    </div>
                </div>

                <div class="p-4 border-b border-[#222] space-y-3 shrink-0">
                    <div class="text-[#555] text-xs">> CONNECT_TO_NODE</div>
                        <div class="flex gap-2">
                            <input v-model="joinCode" @keydown.enter="joinByCode" type="text" placeholder="ACCESS_CODE..." class="flex-1 min-w-0 bg-transparent border-b border-[#333] focus:border-[#555] px-1 py-1 outline-none text-white placeholder-[#333] transition-colors text-sm uppercase">
                            <button @click="joinByCode" class="text-[#555] hover:text-white transition-colors px-2 shrink-0">[ > ]</button>
                        </div>
                </div>

                <div class="flex-1 overflow-y-auto custom-scrollbar p-4 space-y-2 min-h-0">
                    <div class="text-[#555] mb-4 text-xs">--- AVAILABLE_NODES ---</div>
                    
                    <div v-for="room in chatStore.activeRoom ? [chatStore.activeRoom, ...(chatStore.rooms || []).filter(r => r.id !== chatStore.activeRoom?.id)] : (chatStore.rooms || [])" :key="room.id" 
                         @click="selectRoom(room)"
                         class="cursor-pointer flex items-center gap-3 transition-colors group p-2"
                         :class="chatStore.activeRoom?.id === room.id ? 'bg-white/5 text-white' : 'text-[#555] hover:bg-white/5 hover:text-[#aaa]'">
                        
                        <div class="w-6 h-6 border border-[#222] flex items-center justify-center overflow-hidden isolated-element shrink-0">
                            <img v-if="room.avatar_path" :src="`/storage/${room.avatar_path}`" class="w-full h-full object-cover grayscale group-hover:grayscale-0 transition-all duration-300">
                            <span v-else class="text-[10px] text-white">{{ room.name.charAt(0) }}</span>
                        </div>

                        <div class="flex-1 truncate text-sm">
                            <span>[{{ room.type === 'private' ? 'SEC' : 'PUB' }}]</span> {{ room.name }}
                        </div>
                    </div>
                </div>
            </div>

            <div class="flex-1 flex flex-col relative bg-black/30 min-h-0 overflow-hidden">
                
                <div class="flex-1 flex flex-col min-w-0 transition-all duration-300 relative min-h-0" :class="{'mr-80': isRoomInfoOpen}">
                    
                    <template v-if="chatStore.activeRoom">
                        <div class="p-4 border-b border-[#222] flex justify-between items-center z-10 text-[#555] bg-black/80 shrink-0">
                            <div class="text-white flex items-center gap-2 truncate pr-4 text-sm">
                                > SYSTEM_READY // NODE: {{ chatStore.activeRoom.name }}
                                <span class="w-2 h-3 bg-white animate-pulse inline-block ml-1"></span>
                            </div>
                            <button @click="isRoomInfoOpen = !isRoomInfoOpen" class="hover:text-white transition-colors text-sm">
                                [ INFO ]
                            </button>
                        </div>

                        <div id="chat-container" class="flex-1 overflow-y-auto p-4 space-y-4 custom-scrollbar bg-black/20 min-h-0 gpu-accelerated-scroll">
                            <div v-for="msg in displayedMessages" :key="msg.id" class="flex gap-4 p-2 transition-colors hover:bg-white/5">
                                
                                <div v-if="msg.user && msg.user.id !== authStore.user?.id" 
                                     @click="handleUserClick(msg.user)"
                                     class="w-10 h-10 shrink-0 border border-[#222] flex items-center justify-center overflow-hidden isolated-element cursor-pointer hover:border-[#555] transition-colors">
                                    <img v-if="msg.user.avatar_path" :src="`/storage/${msg.user.avatar_path}`" class="w-full h-full object-cover grayscale hover:grayscale-0 transition-all duration-300">
                                    <span v-else class="text-[#555]">{{ msg.user.name.charAt(0) }}</span>
                                </div>
                                <div v-else class="w-10 shrink-0 text-right text-[#444] pt-1 text-xs">
                                    <span v-if="msg.user && msg.user.id === authStore.user?.id" @click="handleUserClick(msg.user)" class="cursor-pointer hover:text-white transition-colors">ME ></span>
                                    <span v-else>SYS ></span>
                                </div>
                                
                                <div class="flex-1 min-w-0">
                                    <div class="text-[#444] text-[11px] mb-1 cursor-pointer hover:text-white transition-colors inline-block" 
                                         v-if="msg.user && msg.user.id !== authStore.user?.id"
                                         @click="handleUserClick(msg.user)">
                                        {{ msg.user.name }} >
                                    </div>
                                    
                                    <div class="text-white whitespace-pre-wrap break-words text-sm" :class="{'text-[#666]': !msg.user}">
                                        {{ msg.body }}
                                    </div>

                                    <div v-if="msg.file_path" class="mt-2 text-xs isolated-element">
                                        <a v-if="isImage(msg.file_path)" :href="`/api/messages/${msg.id}/file`" target="_blank" class="inline-block">
                                            <img :src="`/api/messages/${msg.id}/file`" class="max-w-full max-h-64 object-contain border border-[#222] p-1 grayscale hover:grayscale-0 transition-all duration-300" alt="IMG_DATA">
                                        </a>
                                        <div v-else-if="isVideo(msg.file_path)" class="mt-1 border border-[#222] p-1 inline-block">
                                            <video controls :src="`/api/messages/${msg.id}/file`" class="max-w-full max-h-64 outline-none bg-black grayscale"></video>
                                        </div>
                                        <div v-if="msg.file_path" class="mt-2 flex flex-col gap-1">

                                        <div v-if="isAudio(msg.file_path)" class="border border-[#222] p-2 inline-block isolated-element max-w-max">
                                            <button 
                                                @click="audioStore.play(`/api/messages/${msg.id}/file`, msg.file_path.split('/').pop())" 
                                                class="text-[#555] hover:text-white transition-colors flex items-center gap-2"
                                            >
                                                <span :class="{'text-white animate-pulse': audioStore.currentUrl === `/api/messages/${msg.id}/file` && audioStore.isPlaying}">
                                                    {{ (audioStore.currentUrl === `/api/messages/${msg.id}/file` && audioStore.isPlaying) ? '[ || ]' : '[ > ]' }}
                                                </span>
                                                AUDIO_STREAM: {{ formatFileName(msg.file_path) }}
                                            </button>
                                        </div>

                                        <div v-else>
                                            <a :href="`/api/messages/${msg.id}/file`" target="_blank" class="file-link text-yellow-500 hover:underline">
                                                FILE: {{ formatFileName(msg.file_path) }}
                                            </a>
                                        </div>

                                    </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="p-4 border-t border-[#222] bg-black/80 shrink-0">
                            <div class="flex items-center gap-3">
                                <span class="text-[#555] shrink-0 text-sm">CMD ></span>
                                <input v-model="newMessage" @keydown.enter="sendMessage" type="text" placeholder="TYPE_COMMAND..." 
                                       class="flex-1 bg-transparent border-b border-[#333] px-1 py-1 outline-none focus:border-[#555] text-white placeholder-[#333] transition-colors text-sm">
                                <label class="cursor-pointer text-[#555] hover:text-white transition-colors shrink-0 text-sm">
                                    <input type="file" class="hidden" @change="handleFileUpload"> [ ATTACH ]
                                </label>
                                <button @click="sendMessage" 
                                    :disabled="chatStore.isUploading || (!newMessage.trim() && !selectedFile) || isPenaltyActive" 
                                    class="border border-[#333] px-4 py-1 hover:text-white transition-colors text-sm"
                                    :class="isPenaltyActive ? 'text-[#ff3333] border-[#ff3333] cursor-not-allowed opacity-100 font-black tracking-widest' : 'text-[#555] hover:border-[#555] disabled:opacity-30 disabled:hover:border-[#333] disabled:hover:text-[#555]'">
                                    {{ isPenaltyActive ? `[ LOCKED_SYS: ${penaltyTimeLeft}s ]` : '[ EXEC ]' }}
                                </button>
                            </div>
                        </div>
                    </template>
                    
                    <div v-else class="flex-1 flex items-center justify-center text-[#444] text-sm">
                        > SYSTEM_READY // AWAITING_NODE_CONNECTION
                        <span class="w-3 h-4 bg-[#444] animate-pulse inline-block ml-2"></span>
                    </div>
                </div>

                <div class="absolute top-0 right-0 h-full w-80 bg-[#050505]/95 backdrop-blur-md border-l border-[#222] transform transition-transform duration-300 z-20 flex flex-col min-h-0"
                     :class="isRoomInfoOpen ? 'translate-x-0' : 'translate-x-full'">
                    
                    <div class="p-4 border-b border-[#222] flex justify-between items-center text-[#555] shrink-0">
                        <span class="text-white">--- NODE_DETAILS ---</span>
                        <button @click="isRoomInfoOpen = false" class="hover:text-white transition-colors">[ X ]</button>
                    </div>
                    
                    <div class="flex-1 overflow-y-auto p-4 custom-scrollbar min-h-0" v-if="chatStore.activeRoom">
                        <div class="w-32 h-32 mx-auto border border-[#222] flex items-center justify-center overflow-hidden mb-6 isolated-element">
                            <img v-if="chatStore.activeRoom.avatar_path" :src="`/storage/${chatStore.activeRoom.avatar_path}`" class="w-full h-full object-cover grayscale hover:grayscale-0 transition-all duration-300">
                            <span v-else class="text-4xl text-[#555]">{{ chatStore.activeRoom.name.charAt(0) }}</span>
                        </div>
                        
                        <h2 class="text-center mb-2 text-white">{{ chatStore.activeRoom.name }}</h2>
                        <p class="text-xs text-center text-[#555] mb-8">{{ chatStore.activeRoom.description || 'NO_DESC_DATA' }}</p>

                        <div v-if="isAdmin" class="border border-[#222] p-4 mb-8">
                            <div class="text-[#ff3333] mb-4 text-xs">> SYS_ADMIN_ACCESS</div>
                            
                            <div v-if="chatStore.activeRoom.type === 'private'" class="mb-4">
                                <label class="text-[#555] text-xs mb-1 block">ACCESS_KEY / PACKET:</label>
                                <div class="flex gap-2">
                                    <input type="text" readonly :value="chatStore.activeRoom.invite_code" class="w-full bg-transparent border-b border-[#555] px-1 py-1 text-white text-center outline-none">
        
                                    <button @click="copyFullInvite" class="text-[#555] hover:text-white transition-colors" title="Копировать полный инвайт-пакет">
                                        [ E ]
                                    </button>
        
                                    <button @click="regenerateCode" class="text-[#555] hover:text-white transition-colors" title="Перегенерировать ключ">[ ↻ ]</button>
                                </div>
                            </div>

                            <div class="space-y-4">
                                <div>
                                    <label class="text-[#555] text-xs">ID:</label>
                                    <input v-model="editRoomForm.name" type="text" class="w-full bg-transparent border-b border-[#555] px-1 py-1 outline-none focus:border-white text-white">
                                </div>
                                <div>
                                    <label class="text-[#555] text-xs">DESC:</label>
                                    <textarea v-model="editRoomForm.description" class="w-full bg-transparent border border-[#555] px-2 py-1 outline-none focus:border-white resize-none h-16 text-white"></textarea>
                                </div>
                                
                                <label class="block text-center text-[#555] cursor-pointer border border-dashed border-[#222] p-2 hover:border-white hover:text-white transition-colors">
                                    [ {{ newRoomAvatar ? newRoomAvatar.name : 'REPLACE_IMG_DATA' }} ]
                                    <input type="file" class="hidden" accept="image/*" @change="handleRoomAvatar">
                                </label>

                                <button @click="saveRoomChanges" :disabled="chatStore.isUploading" class="w-full border border-[#555] text-[#555] hover:text-white hover:border-white py-1 transition-colors disabled:opacity-30">
                                    {{ chatStore.isUploading ? 'PROCESSING...' : '[ OVERWRITE_DATA ]' }}
                                </button>
                            </div>

                            <div class="mt-6 pt-4 border-t border-[#222]">
                                <button @click="deleteCurrentRoom" class="w-full text-[#ff3333] hover:text-white border border-transparent hover:border-[#ff3333] py-1 transition-colors">
                                    [ PURGE_NODE ]
                                </button>
                            </div>
                        </div>

                        <div>
                            <h4 class="text-[#555] mb-4">--- CONNECTED_ENTITIES ---</h4>
                            <div class="space-y-2">
                                <div v-for="user in chatStore.activeRoom.users" :key="user.id" 
                                     @click="handleUserClick(user)"
                                     class="flex items-center gap-3 cursor-pointer p-1 hover:bg-white/5 transition-colors group">
                                    <div class="text-[#555] group-hover:text-white">
                                        <span v-if="user.pivot?.is_admin">*</span>
                                        <span v-else>-</span>
                                    </div>
                                    <div class="flex-1 truncate text-[#aaa] group-hover:text-white transition-colors">
                                        {{ user.name }}
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <ProfileModal :is-open="isProfileOpen" @close="isProfileOpen = false" />
        
        <UserProfileModal 
            :is-open="isUserModalOpen" 
            :user="selectedUserForModal" 
            @close="isUserModalOpen = false" 
        />

        <AdPenaltyOverlay :is-active="isPenaltyActive" />
    </div>
</template>

<script setup>
import { ref, onMounted, onUnmounted, computed, watch } from 'vue';
import { useAuthStore } from '../stores/auth';
import { useChatStore } from '../stores/chat';
import { useRouter } from 'vue-router';
import axios from 'axios';
import * as THREE from 'three';
import { EffectComposer } from 'three/examples/jsm/postprocessing/EffectComposer.js';
import { RenderPass } from 'three/examples/jsm/postprocessing/RenderPass.js';
import { ShaderPass } from 'three/examples/jsm/postprocessing/ShaderPass.js';

import ProfileModal from '../components/ProfileModal.vue';
import UserProfileModal from '../components/UserProfileModal.vue';
import AdPenaltyOverlay from '../components/AdPenaltyOverlay.vue';
import { useAudioStore } from '../stores/audio';

import { encryptMessageAES, decryptMessageAES, generateRoomKey, encryptRoomKeyForUser, generateKeyPair, loadAndCacheRoomKey, getCachedRoomKey } from '../utils/crypto.js';


// антиспам
const clickTimestamps = ref([]);
const isPenaltyActive = ref(false);
const penaltyTimeLeft = ref(0);
let penaltyInterval = null;

const checkSpam = () => {
    const now = Date.now();
    clickTimestamps.value.push(now);
    clickTimestamps.value = clickTimestamps.value.filter(t => now - t < 10000);
    if (clickTimestamps.value.length > 5 && !isPenaltyActive.value) {
        triggerPenalty();
        return true;
    }
    return false;
};

const triggerPenalty = () => {
    isPenaltyActive.value = true;
    penaltyTimeLeft.value = 30;
    clickTimestamps.value = [];

    penaltyInterval = setInterval(() => {
        penaltyTimeLeft.value--;
        if (penaltyTimeLeft.value <= 0) {
            clearInterval(penaltyInterval);
            isPenaltyActive.value = false;
        }
    }, 1000);
};

const authStore = useAuthStore();
const chatStore = useChatStore();
const router = useRouter();

const glCanvasBack = ref(null);
const isProfileOpen = ref(false);
const isRoomInfoOpen = ref(false);
const newRoomName = ref('');
const newRoomType = ref('public');
const joinCode = ref('');
const newMessage = ref('');
const selectedFile = ref(null);
const editRoomForm = ref({ name: '', description: '' });
const newRoomAvatar = ref(null);
const isUserModalOpen = ref(false);
const selectedUserForModal = ref(null);

// переменные лоадера
const isAppLoading = ref(true);
const loaderCanvas = ref(null);
let loaderAnimId = null;
let isExiting = false;

const audioStore = useAudioStore();
const isAudio = (path) => {
    if (!path) return false;
    return /\.(mp3|wav|ogg|aac|m4a)$/i.test(path);
};

const handleUserClick = (clickedUser) => {
    if (!clickedUser) return;
    if (clickedUser.id === authStore.user?.id) {
        isProfileOpen.value = true;
    } else {
        selectedUserForModal.value = clickedUser;
        isUserModalOpen.value = true;
    }
};

const isImage = (path) => {
    if (!path) return false;
    return /\.(jpg|jpeg|png|gif|webp)$/i.test(path);
};

const isVideo = (path) => {
    if (!path) return false;
    return /\.(mp4|webm|ogg)$/i.test(path);
};

// интро с кольцами
const initLoaderCanvas = (onComplete) => {
    if (!loaderCanvas.value) return;
    const ctx = loaderCanvas.value.getContext('2d');
    const chars = '0189ABCDEF_-/\\*#@';
    
    let rings = [];
    const ringSpeed = 4.5;    
    const ringSpacing = 220; 
    const ringWidth = 100;   
    let time = 0;

    const resize = () => {
        if (!loaderCanvas.value) return;
        loaderCanvas.value.width = window.innerWidth;
        loaderCanvas.value.height = window.innerHeight;
    };
    window.addEventListener('resize', resize);
    resize();

    const draw = () => {
        if (!loaderCanvas.value) return;
        const w = loaderCanvas.value.width;
        const h = loaderCanvas.value.height;
        const cx = w / 2;
        const cy = h / 2;
        const maxDist = Math.hypot(cx, cy);

        if (!isExiting) {
            if (rings.length === 0 || rings[rings.length - 1] > ringSpacing) {
                rings.push(0);
            }
        }

        for (let i = 0; i < rings.length; i++) {
            rings[i] += ringSpeed;
        }
        
        rings = rings.filter(r => r - ringWidth < maxDist);

        if (isExiting && rings.length === 0) {
            window.removeEventListener('resize', resize);
            onComplete();
            return;
        }

        ctx.globalCompositeOperation = 'source-over';
        ctx.fillStyle = '#050505';
        ctx.fillRect(0, 0, w, h);

        if (isExiting) {
            let eraseRadius = 0;
            if (rings.length > 0) {
                eraseRadius = Math.max(0, rings[rings.length - 1] - ringWidth * 0.8);
            } else {
                eraseRadius = maxDist + 100; 
            }
            
            if (eraseRadius > 0) {
                ctx.globalCompositeOperation = 'destination-out';
                ctx.fillStyle = '#000000';
                ctx.beginPath();
                ctx.arc(cx, cy, eraseRadius, 0, Math.PI * 2);
                ctx.fill();
            }
        }

        ctx.globalCompositeOperation = 'source-over';
        ctx.font = 'bold 14px monospace';
        ctx.textAlign = 'center';
        ctx.textBaseline = 'middle';

        time += 0.5;
        const step = 20; 

        for (let x = 0; x < w; x += step) {
            for (let y = 0; y < h; y += step) {
                const dist = Math.hypot(x - cx, y - cy);
                let charAlpha = 0;
                for (let r of rings) {
                    const diff = Math.abs(dist - r);
                    if (diff < ringWidth) {
                        const intensity = Math.pow(1.0 - (diff / ringWidth), 1.5);
                        charAlpha = Math.max(charAlpha, intensity);
                    }
                }

                if (charAlpha > 0.05) {
                    const charIdx = Math.floor((x + y + time) % chars.length);
                    const colorValue = Math.floor(charAlpha * 200 + 55);
                    ctx.fillStyle = `rgba(${colorValue}, ${colorValue}, ${colorValue}, ${charAlpha * 0.9})`;
                    ctx.fillText(chars[charIdx], x, y);
                }
            }
        }

        loaderAnimId = requestAnimationFrame(draw);
    };
    draw();
};

// ТHREE.JS
let renderer, composer, scene, camera, crtPass, animationId;

const initThreeJS = () => {
    if (!glCanvasBack.value) return;

    scene = new THREE.Scene();
    camera = new THREE.OrthographicCamera(-1, 1, 1, -1, 0, 1);
    
    renderer = new THREE.WebGLRenderer({ canvas: glCanvasBack.value, alpha: false });
    renderer.setPixelRatio(1); 
    renderer.setSize(window.innerWidth, window.innerHeight);

    const geometry = new THREE.PlaneGeometry(2, 2);
    const material = new THREE.MeshBasicMaterial({ color: 0x050505 });
    const mesh = new THREE.Mesh(geometry, material);
    scene.add(mesh);

    composer = new EffectComposer(renderer);
    composer.addPass(new RenderPass(scene, camera));

    const CRTShader = {
        uniforms: {
            tDiffuse: { value: null },
            time: { value: 0.0 },
            resolution: { value: new THREE.Vector2(window.innerWidth, window.innerHeight) },
            curvature: { value: 4.0 },           
            scanlineIntensity: { value: 0.3 },   
            scanlineCount: { value: 600.0 },
            gridIntensity: { value: 0.4 },       
            gridScale: { value: 1.5 },           
            flickerAmount: { value: 0.02 },
            vignetteAmount: { value: 0.7 },
        },
        vertexShader: `
            varying vec2 vUv;
            void main() { vUv = uv; gl_Position = projectionMatrix * modelViewMatrix * vec4(position, 1.0); }
        `,
        fragmentShader: `
            uniform sampler2D tDiffuse; uniform float time; uniform vec2 resolution; 
            uniform float curvature; uniform float scanlineIntensity; uniform float scanlineCount; 
            uniform float gridIntensity; uniform float gridScale; uniform float flickerAmount; uniform float vignetteAmount;
            varying vec2 vUv;

            vec2 curveRemapUV(vec2 uv) {
                vec2 cuv = uv * 2.0 - 1.0;
                vec2 offset = abs(cuv.yx) / vec2(curvature);
                cuv += cuv * offset * offset;
                cuv *= 0.95; 
                return cuv * 0.5 + 0.5;
            }

            void main() {
                vec2 uv = curveRemapUV(vUv);
                
                if (uv.x < 0.0 || uv.x > 1.0 || uv.y < 0.0 || uv.y > 1.0) {
                    gl_FragColor = vec4(0.0, 0.0, 0.0, 1.0);
                    return;
                }

                vec4 col = vec4(0.01, 0.01, 0.01, 1.0); 

                vec2 pixelCoords = uv * resolution / gridScale;
                vec2 grid = abs(sin(pixelCoords * 3.14159));
                float gridLine = smoothstep(0.96, 1.0, max(grid.x, grid.y));
                
                col.rgb += vec3(gridLine * gridIntensity * 0.5);

                float scanline = sin(uv.y * scanlineCount + time * 5.0) * 0.5 + 0.5;
                col.rgb *= 1.0 - (scanlineIntensity * scanline);

                vec2 cuv = uv * 2.0 - 1.0;
                float vign = smoothstep(1.6, 0.4, length(cuv) * vignetteAmount);
                col.rgb *= vign;
                col.rgb *= 1.0 + flickerAmount * sin(time * 80.0);

                gl_FragColor = col;
            }
        `
    };

    crtPass = new ShaderPass(CRTShader);
    crtPass.renderToScreen = true;
    composer.addPass(crtPass);

    animate();
};

const animate = () => {
    animationId = requestAnimationFrame(animate);
    if (crtPass) {
        crtPass.uniforms.time.value = performance.now() / 1000;
    }
    composer.render();
};

const handleResize = () => {
    if (!renderer) return;
    renderer.setSize(window.innerWidth, window.innerHeight);
    crtPass.uniforms.resolution.value.set(window.innerWidth, window.innerHeight);
};

// VUЕ
onMounted(async () => {
    window.addEventListener('resize', handleResize);
    initThreeJS();

    isAppLoading.value = true;
    isExiting = false;
    
    initLoaderCanvas(() => {
        isAppLoading.value = false;
    });

    const startTime = Date.now();

    try {
        if (!localStorage.getItem('v0id_pub') || !localStorage.getItem('v0id_priv')) {
            console.log("> INIT_CRYPTO: Генерация RSA ключей устройства...");
            const { publicKeyJwk, privateKeyJwk } = await generateKeyPair();
    
            localStorage.setItem('v0id_pub', JSON.stringify(publicKeyJwk));
            localStorage.setItem('v0id_priv', JSON.stringify(privateKeyJwk));
            
            await axios.post('/api/user/public-key', {
                public_key_jwk: JSON.stringify(publicKeyJwk)
            });
            console.log("> INIT_CRYPTO: Ключи успешно синхронизированы.");
        }

        await chatStore.fetchRooms();
        
        if (!chatStore.activeRoom && chatStore.rooms.length > 0) {
            selectRoom(chatStore.rooms[0]);
        }
    } finally {
        const elapsed = Date.now() - startTime;
        const remainingTime = Math.max(0, 3000 - elapsed);
        setTimeout(() => { isExiting = true; }, remainingTime);
    }
});

onUnmounted(() => {
    window.removeEventListener('resize', handleResize);
    cancelAnimationFrame(animationId);
    if (renderer) renderer.dispose();
});

// Логика чата
const selectRoom = async (room) => {
    isRoomInfoOpen.value = false;
    await chatStore.selectRoom(room);
};

watch(() => chatStore.activeRoom, (room) => {
    if (room) {
        editRoomForm.value.name = room.name;
        editRoomForm.value.description = room.description || '';
        newRoomAvatar.value = null;
    }
}, { deep: true });

const isAdmin = computed(() => {
    if (!chatStore.activeRoom || !chatStore.activeRoom.users || !authStore.user) return false;
    const me = chatStore.activeRoom.users.find(u => String(u.id) === String(authStore.user.id));
    return me?.pivot?.is_admin === true || me?.pivot?.is_admin === 1;
});

const logout = async () => {
    try { await axios.post('/api/logout'); } catch (e) {}
    await authStore.logout();
    window.location.href = '/login'; 
};

const createNewRoom = async () => {
    if (!newRoomName.value.trim()) return;

    if (newRoomType.value === 'private') {
        // 1. Создаем AES-ключ для комнаты
        const roomAesKey = await generateRoomKey(); 
        
        let pubKeyRaw = localStorage.getItem('v0id_pub');
        
        // 2. АВТО-ВОССТАНОВЛЕНИЕ: Если ключей нет, создаем их на лету!
        if (!pubKeyRaw || !localStorage.getItem('v0id_priv')) {
            console.log("> SYS: Ключи не найдены. Экстренная генерация...");
            const { publicKeyJwk, privateKeyJwk } = await generateKeyPair();
            
            localStorage.setItem('v0id_pub', JSON.stringify(publicKeyJwk));
            localStorage.setItem('v0id_priv', JSON.stringify(privateKeyJwk));
            
            await axios.post('/api/user/public-key', {
                public_key_jwk: JSON.stringify(publicKeyJwk)
            });
            
            pubKeyRaw = JSON.stringify(publicKeyJwk);
            console.log("> SYS: Ключи восстановлены и синхронизированы.");
        }
        
        // 3. Запечатываем AES-ключ
        const myEncryptedKey = await encryptRoomKeyForUser(roomAesKey, JSON.parse(pubKeyRaw));

        // 4. Отправляем в стор
        const room = await chatStore.createRoom(newRoomName.value, 'private', myEncryptedKey);
        selectRoom(room);
        
    } else {
        // Обычная паблик нода
        const room = await chatStore.createRoom(newRoomName.value, 'public');
        selectRoom(room);
    }
    
    newRoomName.value = '';
};

const joinByCode = async () => {
    if (!joinCode.value.trim()) return;
    try {
        const response = await axios.post('/api/rooms/join', { 
            invite_data: joinCode.value 
        });
        
        const { room, temporary_raw_aes_key } = response.data;
        
        const binaryKey = atob(temporary_raw_aes_key);
        const keyBytes = new Uint8Array([...binaryKey].map(c => c.charCodeAt(0)));
        const aesKey = await window.crypto.subtle.importKey(
            "raw", keyBytes, { name: "AES-GCM" }, true, ["encrypt", "decrypt"]
        );

        await loadAndCacheRoomKey(room.id, await encryptRoomKeyForUser(aesKey, JSON.parse(localStorage.getItem('v0id_pub'))));
        const myEncryptedKey = await encryptRoomKeyForUser(aesKey, JSON.parse(localStorage.getItem('v0id_pub')));
        await axios.post(`/api/rooms/${room.id}/save-my-key`, {
            encrypted_room_key: myEncryptedKey
        });

        if (!chatStore.rooms.find(r => r.id === room.id)) {
            chatStore.rooms.unshift(room);
        }
        selectRoom(room);
        joinCode.value = '';
        alert("УСПЕШНОЕ ПОДКЛЮЧЕНИЕ К НОДЕ");
    } catch (e) {
        console.error(e);
        alert('Ошибка входа: ' + (e.response?.data?.message || 'Криптографическая ошибка'));
    }
};

const handleFileUpload = (e) => {
    const file = e.target.files[0];
    if (file && file.size <= 104857600) selectedFile.value = file;
    else alert('Макс. 100 МБ');
};

const formatFileName = (path) => {
    if (!path) return '';
    const filename = path.split('/').pop();
    return filename.replace(/^\d+_/, '');
};

const sendMessage = async () => {
    if (isPenaltyActive.value) return;
    if (checkSpam()) return;
    if (!newMessage.value.trim() && !selectedFile.value) return;

    let payload = { body: newMessage.value };

    if (chatStore.activeRoom.type === 'private') {
        let aesKey = getCachedRoomKey(chatStore.activeRoom.id);
        
        if (!aesKey) {
            // Берем зашифрованный ключ из данных комнаты (как мы его получаем с сервера)
            // Допустим, мы добавили его в pivot или просто в объект
            const me = chatStore.activeRoom.users.find(u => String(u.id) === String(authStore.user.id));
            const encKey = me?.pivot?.encrypted_room_key;

            if (!encKey) {
                alert("ОШИБКА: Ключ для этой комнаты не найден в БД!");
                return;
            }
            
            // Инициализируем ключ через наш единый модуль
            aesKey = await loadAndCacheRoomKey(chatStore.activeRoom.id, encKey);
        }

        const encrypted = await encryptMessageAES(newMessage.value, aesKey);
        payload = { 
            body:'[ENCRYPTED MESSAGE]',
            ciphertext: encrypted.ciphertext, 
            iv: encrypted.iv 
        };
    }
    
    await chatStore.sendMessage(payload, selectedFile.value);
    newMessage.value = '';
    selectedFile.value = null;
};

const displayedMessages = computed(() => {
    return chatStore.messages.map(msg => {
        if (chatStore.activeRoom.type !== 'private' || !msg.ciphertext) {
            return msg;
        }
        if (chatStore.decryptedMessages[msg.id]) {
            return { ...msg, body: chatStore.decryptedMessages[msg.id] };
        }
        decryptAndCache(msg);
        return { ...msg, body: '[ DECRYPTING... ]' };
    });
});

async function decryptAndCache(msg) {
    if (!msg.ciphertext) {
        chatStore.setDecryptedText(msg.id, msg.body || ' ');
        return;
    }

    let aesKey = getCachedRoomKey(chatStore.activeRoom.id); 

    if (!aesKey) {
        const me = chatStore.activeRoom.users.find(u => String(u.id) === String(authStore.user.id));
        const encKey = me?.pivot?.encrypted_room_key;
        
        if (encKey) {
            try {
                aesKey = await loadAndCacheRoomKey(chatStore.activeRoom.id, encKey);
            } catch (e) {
                console.error("SYS: Не удалось восстановить ключ из базы", e);
            }
        }
    }

    if (aesKey) {
        try {
            const text = await decryptMessageAES(msg.ciphertext, msg.iv, aesKey);
            chatStore.setDecryptedText(msg.id, text || ' ');
        } catch (e) {
            chatStore.setDecryptedText(msg.id, '[ ОШИБКА ДЕШИФРОВКИ ]');
        }
    } else {
        chatStore.setDecryptedText(msg.id, '[ ОШИБКА: НЕТ КЛЮЧА ]');
    }
}

const handleRoomAvatar = (e) => {
    if (e.target.files[0]) newRoomAvatar.value = e.target.files[0];
};

const saveRoomChanges = async () => {
    const formData = new FormData();
    formData.append('name', editRoomForm.value.name);
    formData.append('description', editRoomForm.value.description);
    if (newRoomAvatar.value) formData.append('avatar', newRoomAvatar.value);

    try {
        await chatStore.updateRoom(chatStore.activeRoom.id, formData);
        newRoomAvatar.value = null;
    } catch (e) {
        alert('Ошибка');
    }
};

const regenerateCode = async () => {
    if (confirm('Сбросить код?')) {
        await chatStore.regenerateCode(chatStore.activeRoom.id);
    }
};

const copyFullInvite = async () => {
    const room = chatStore.activeRoom;
    if (!room) return;
    
    // достаем живой ключ прямо из памяти (utils/crypto)
    const aesKey = getCachedRoomKey(room.id);
    if (!aesKey) {
        alert("ОШИБКА: Ключ не загружен в память. Напишите что-нибудь в чат или перезайдите.");
        return;
    }

    const rawKey = await window.crypto.subtle.exportKey("raw", aesKey);
    const base64Key = btoa(String.fromCharCode(...new Uint8Array(rawKey)));

    const inviteString = btoa(`${room.invite_code}:${base64Key}`);
    await navigator.clipboard.writeText(inviteString);
    alert("КРИПТО-ИНВАЙТ СКОПИРОВАН");
};

const deleteCurrentRoom = async () => {
    if (confirm(`ВНИМАНИЕ! Вы точно хотите безвозвратно удалить комнату "${chatStore.activeRoom.name}"?`)) {
        try {
            await chatStore.deleteRoom(chatStore.activeRoom.id);
            isRoomInfoOpen.value = false;
        } catch (e) {
            alert('Не удалось удалить комнату.');
        }
    }
};
</script>

<style scoped>
.custom-scrollbar::-webkit-scrollbar { width: 6px; }
.custom-scrollbar::-webkit-scrollbar-track { background: transparent; }
.custom-scrollbar::-webkit-scrollbar-thumb { background: #333; }
.custom-scrollbar::-webkit-scrollbar-thumb:hover { background: #555; }

.isolated-element {
    isolation: isolate; 
    position: relative; 
    z-index: 1;         
    mix-blend-mode: normal !important; 
}

/* аппаратное ускорение */
.gpu-accelerated-scroll {
    scroll-behavior: smooth;
    transform: translateZ(0);
    backface-visibility: hidden;
    perspective: 1000px;
    will-change: transform, scroll-position;
    -webkit-overflow-scrolling: touch;
}

/* Оптимизация тяжелых CSS-фильтров при наведении */
.isolated-element img {
    will-change: filter;
    transform: translateZ(0);
}
</style>