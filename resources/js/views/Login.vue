<template>
  <div class="webgl-terminal-wrapper">
    <input 
      ref="hiddenInput" 
      class="hidden-input" 
      v-model="currentInputValue"
      @input="handleInput"
      @keydown.enter="executeAuth"
      
    />
    
    <canvas ref="glCanvas" class="gl-canvas" :class="{ 'is-on': isPoweredOn }"></canvas>
  </div>
</template>

<script setup>
import { ref, reactive, onMounted, onUnmounted, watch } from 'vue'
import { useRouter } from 'vue-router'
import * as THREE from 'three'
import { EffectComposer } from 'three/examples/jsm/postprocessing/EffectComposer.js'
import { RenderPass } from 'three/examples/jsm/postprocessing/RenderPass.js'
import { ShaderPass } from 'three/examples/jsm/postprocessing/ShaderPass.js'
import axios from 'axios'
import { useAuthStore } from '../stores/auth'

const router = useRouter()
const authStore = useAuthStore()
const glCanvas = ref(null)
const hiddenInput = ref(null)
const isRegister = ref(false)
const activeField = ref('login')
const form = reactive({ login: '', password: '' })
const currentInputValue = ref('')
const isPoweredOn = ref(false)
const errorMessage = ref('')
const isLoading = ref(false)
const showVerificationAlert = ref(false)

watch(activeField, (newField) => {
  currentInputValue.value = form[newField]
  hiddenInput.value?.focus()
})

const handleInput = (e) => {
  form[activeField.value] = e.target.value
}

const toggleMode = () => {
  isRegister.value = !isRegister.value
  form.login = ''
  form.password = ''
  currentInputValue.value = ''
  activeField.value = 'login'
  errorMessage.value = ''
}

const handleKeydown = (e) => {
  if (e.key === 'ArrowDown' || e.key === 'Tab') {
    e.preventDefault()
    activeField.value = activeField.value === 'login' ? 'password' : 'login'
  } else if (e.key === 'ArrowUp') {
    e.preventDefault()
    activeField.value = activeField.value === 'password' ? 'login' : 'password'
  } else if (e.key === 'ArrowRight' || e.key === 'ArrowLeft') {
    e.preventDefault()
    toggleMode()
  } else if (e.key === 'Enter') {
    e.preventDefault()
    executeAuth()
  }
}

const generateAlias = () => {
  const prefixes = ['Void', 'Crimson', 'Pale', 'Grim', 'Silver', 'Abyssal', 'Neon', 'Rust', 'Dusk', 'Ashen']
  const nouns = ['Revenant', 'Fiend', 'Hunter', 'Shade', 'Crow', 'Drifter', 'Vessel', 'Phantom', 'Wraith', 'Hound']
  
  const p = prefixes[Math.floor(Math.random() * prefixes.length)]
  const n = nouns[Math.floor(Math.random() * nouns.length)]
  const tag = Math.floor(1000 + Math.random() * 9000)
  
  return `${p}${n}#${tag}`
}

const executeAuth = async () => {
  if (form.login.length === 0 || form.password.length === 0 || isLoading.value) return
  
  isLoading.value = true
  errorMessage.value = ''
  
  try {
    await axios.get('/sanctum/csrf-cookie')
    
    const endpoint = isRegister.value ? '/api/register' : '/api/login'
    
    const payload = { 
      email: form.login, 
      password: form.password,
      password_confirmation: form.password 
    }

    if (isRegister.value) {
      payload.name = generateAlias()
    }
    
    await axios.post(endpoint, payload)

    // логика регистрации
    if (isRegister.value) {
      toggleMode()
      form.login = payload.email
      currentInputValue.value = ''
      activeField.value = 'password'
      
      //email подтверждение (алерт)
      showVerificationAlert.value = true
      updateUICanvas()

      setTimeout(() => { 
        showVerificationAlert.value = false
        updateUICanvas()
      }, 8000)
      
      isLoading.value = false
      return
    }

    try {
        await authStore.fetchUser()
    } catch (e) {
        console.warn('Не удалось загрузить профиль перед переходом', e)
    }
    router.push('/')

  } catch (error) {
    console.error('AUTH_DEBUG:', error.response) 
    
    const validationErrors = error.response?.data?.errors
    let errorText = 'SYS_ERR: ACCESS DENIED'
    
    if (validationErrors) {
        const firstKey = Object.keys(validationErrors)[0]
        errorText = validationErrors[firstKey][0]
    } else if (error.response?.data?.message) {
        errorText = error.response.data.message
    }

    errorText = errorText.replace('email', 'ID').toUpperCase()
    errorMessage.value = errorText.length > 40 ? errorText.substring(0, 40) + '...' : errorText

    form.password = '' 
    currentInputValue.value = ''
    activeField.value = 'password'
    
    setTimeout(() => { errorMessage.value = '' }, 4000)
  } finally {
    isLoading.value = false
  }
}

const uiCanvas = document.createElement('canvas')
const uiCtx = uiCanvas.getContext('2d')
let uiTexture = null

const updateUICanvas = () => {
  const dpr = 2; 
  const width = window.innerWidth * dpr;
  const height = window.innerHeight * dpr;
  
  if (uiCanvas.width !== width || uiCanvas.height !== height) {
    uiCanvas.width = width;
    uiCanvas.height = height;
  }

  const fontSize = Math.max(24, Math.floor(height * 0.035)); 
  const leftX = width * 0.15; 
  let currentY = height * 0.25; 
  const spacing = fontSize * 2;

  uiCtx.fillStyle = '#0f0f0f'; 
  uiCtx.fillRect(0, 0, width, height);

  uiCtx.font = `bold ${fontSize}px monospace`;
  uiCtx.textAlign = 'left';
  uiCtx.textBaseline = 'top'; 

  const blink = Math.floor(Date.now() / 500) % 2 === 0;

  uiCtx.fillStyle = !isRegister.value ? '#ffffff' : '#555555';
  uiCtx.fillText('[ AUTH ]', leftX, currentY);
  uiCtx.fillStyle = '#ffffff';
  uiCtx.fillText(' --- ', leftX + fontSize * 4.5, currentY);
  uiCtx.fillStyle = isRegister.value ? '#ffffff' : '#555555';
  uiCtx.fillText('[ INIT_NODE ]', leftX + fontSize * 8, currentY);
  currentY += spacing * 1.5;

  // Статус
  uiCtx.fillStyle = '#ffffff';
  const statusTxt = isRegister.value ? 'AWAITING_NEW_NODE_DATA' : 'AWAITING_CREDENTIALS';
  uiCtx.fillText(`> SYSTEM_READY // ${statusTxt}`, leftX, currentY);
  currentY += spacing * 2;

  // Поля ввода
  const inputOffsetX = leftX + fontSize * 3.5;
  uiCtx.fillText('ID:', leftX, currentY);
  let loginDisplay = form.login + (activeField.value === 'login' && blink ? '_' : '');
  uiCtx.fillText(loginDisplay, inputOffsetX, currentY);
  currentY += spacing * 1.5;
  uiCtx.fillText('KEY:', leftX, currentY);
  let pwdDisplay = '*'.repeat(form.password.length) + (activeField.value === 'password' && blink ? '_' : '');
  uiCtx.fillText(pwdDisplay, inputOffsetX, currentY);
  currentY += spacing * 2;

  // Кнопка EXECUTE
  const isFormValid = form.login.length > 0 && form.password.length > 0;

  if (isLoading.value) {
    uiCtx.fillStyle = '#ffffff';
    if (blink) uiCtx.fillText('> PROCESSING_DATA...', leftX, currentY + fontSize * 0.5);
  } else if (errorMessage.value) {
    uiCtx.fillStyle = '#ff3333'; 
    uiCtx.fillText(`[ERR] ${errorMessage.value}`, leftX, currentY + fontSize * 0.5);
  } else if (isFormValid) {
    uiCtx.strokeStyle = '#ffffff';
    uiCtx.lineWidth = Math.max(2, fontSize * 0.1);
    uiCtx.strokeRect(leftX, currentY, fontSize * 8, fontSize * 2);
    uiCtx.fillText('[ EXECUTE ]', leftX + fontSize * 1.5, currentY + fontSize * 0.5);
  }

  if (uiTexture) uiTexture.needsUpdate = true;
}

// THREE.JS
let renderer, composer, scene, camera, crtPass, pixelatePass, animationId

const initThreeJS = () => {
  scene = new THREE.Scene()
  camera = new THREE.OrthographicCamera(-1, 1, 1, -1, 0, 1)
  
  renderer = new THREE.WebGLRenderer({ canvas: glCanvas.value, alpha: false })
  renderer.setPixelRatio(window.devicePixelRatio)
  renderer.setSize(window.innerWidth, window.innerHeight)

  uiTexture = new THREE.CanvasTexture(uiCanvas)
  uiTexture.minFilter = THREE.NearestFilter
  uiTexture.magFilter = THREE.NearestFilter

  const geometry = new THREE.PlaneGeometry(2, 2)
  const material = new THREE.MeshBasicMaterial({ map: uiTexture })
  const mesh = new THREE.Mesh(geometry, material)
  scene.add(mesh)

  composer = new EffectComposer(renderer)
  composer.addPass(new RenderPass(scene, camera))

  const pixelateShader = {
    uniforms: {
      tDiffuse: { value: null },
      pixelSize: { value: 2.0 }, 
      resolution: { value: new THREE.Vector2(window.innerWidth, window.innerHeight) },
      pixelHeightRatio: { value: 2.0 } 
    },
    vertexShader: `
      varying vec2 vUv;
      void main() { vUv = uv; gl_Position = projectionMatrix * modelViewMatrix * vec4(position, 1.0); }
    `,
    fragmentShader: `
      uniform sampler2D tDiffuse;
      uniform float pixelSize;
      uniform vec2 resolution;
      uniform float pixelHeightRatio;
      varying vec2 vUv;
      void main() {
        vec2 dxy = pixelSize / resolution;
        vec2 coord = dxy * floor(vUv / dxy);
        gl_FragColor = texture2D(tDiffuse, coord);
      }
    `
  }
  pixelatePass = new ShaderPass(pixelateShader)
  composer.addPass(pixelatePass)

  const CRTShader = {
    uniforms: {
      tDiffuse: { value: null },
      time: { value: 0.0 },
      resolution: { value: new THREE.Vector2(window.innerWidth, window.innerHeight) },
      curvature: { value: 4.0 },      
      vignetteBoost: { value: 1.2 },
      vignetteDarkness: { value: 1.5 },
      scanlineIntensity: { value: 0.075 },
      scanlineCount: { value: 800.0 },
      flickerAmount: { value: 0.1 },
      bloomStrength: { value: 0.4 },   
      glowStrength: { value: 0.8 },    
      glowSpread: { value: 0.02 }, 
      glowThreshold: { value: 0.4 },   
      colorBleedStrength: { value: 0.25 },    
      colorBleedSpread: { value: 0.0004 },    
      chromaticAberration: { value: 0.0015 }, 
      gridIntensity: { value: 0.2 },      
      gridScale: { value: 2 },         
      backgroundColor: { value: new THREE.Vector3(0.1, 0.1, 0.1) }, 
      vignetteAmount: { value: 0.5 },  
    },
    vertexShader: `
      varying vec2 vUv;
      void main() { vUv = uv; gl_Position = projectionMatrix * modelViewMatrix * vec4(position, 1.0); }
    `,
    fragmentShader: `
      uniform sampler2D tDiffuse; uniform float time; uniform vec2 resolution; 
      uniform float curvature; uniform float scanlineIntensity; uniform float scanlineCount; 
      uniform float flickerAmount; uniform float bloomStrength; uniform float glowStrength; 
      uniform float glowSpread; uniform float glowThreshold; uniform float colorBleedStrength; 
      uniform float colorBleedSpread; uniform float chromaticAberration; uniform float gridIntensity; 
      uniform float gridScale; uniform vec3 backgroundColor; uniform float vignetteAmount;
      varying vec2 vUv;

      vec2 curveRemapUV(vec2 uv) {
        vec2 cuv = uv * 2.0 - 1.0;
        vec2 offset = abs(cuv.yx) / vec2(curvature);
        cuv += cuv * offset * offset;
        float barrelDistance = length(cuv);
        cuv *= 1.0 + barrelDistance * barrelDistance * 0.015; 
        cuv *= 0.85; 
        return cuv * 0.5 + 0.5;
      }

      float getBrightness(vec3 color) { return dot(color, vec3(0.2, 0.7, 0.1)); }

      void main() {
        vec2 uv = curveRemapUV(vUv);
        vec4 finalColor = vec4(backgroundColor, 1.0);
        float chromaticOffset = chromaticAberration;
        vec4 r = texture2D(tDiffuse, uv + vec2(chromaticOffset, 0.0));
        vec4 g = texture2D(tDiffuse, uv);
        vec4 b = texture2D(tDiffuse, uv - vec2(chromaticOffset, 0.0));
        vec4 baseColor = vec4(r.r, g.g, b.b, g.a);
        vec4 rColor = texture2D(tDiffuse, uv + vec2(colorBleedSpread, 0.0));
        vec4 bColor = texture2D(tDiffuse, uv - vec2(colorBleedSpread, 0.0));
        vec4 centerColor = mix(baseColor, vec4(rColor.r, baseColor.g, bColor.b, baseColor.a), colorBleedStrength);
        vec4 glow = vec4(0.0);
        float brightness = getBrightness(centerColor.rgb);
        
        if(brightness > glowThreshold) {
            float glowFactor = 0.0;
            for(float i = 1.0; i <= 8.0; i++) {
                float offset = i * glowSpread;
                float weight = pow(0.85, i);
                vec4 sampleL = texture2D(tDiffuse, uv - vec2(offset, 0.0));
                vec4 sampleR = texture2D(tDiffuse, uv + vec2(offset, 0.0));
                vec4 sampleU = texture2D(tDiffuse, uv - vec2(0.0, offset));
                vec4 sampleD = texture2D(tDiffuse, uv + vec2(0.0, offset));
                glowFactor += weight;
                glow += (sampleL + sampleR + sampleU + sampleD) * weight * 0.5;
            }
            glow *= centerColor / max(0.001, brightness);
            glow *= glowStrength * smoothstep(glowThreshold, 1.0, brightness);
        }

        finalColor = mix(centerColor, centerColor + glow, 0.7);
        finalColor += glow * bloomStrength;

        float scanline = sin(uv.y * scanlineCount + time * 10.0) * 0.5 + 0.5;
        scanline = 1.0 - (scanlineIntensity * scanline);
        float flicker = 1.0 + sin(time * 100.0) * flickerAmount;

        float gridX = abs(sin(uv.x * resolution.x / gridScale));
        float gridY = abs(sin(uv.y * resolution.y / gridScale));
        gridX = smoothstep(0.95, 1.0, gridX); gridY = smoothstep(0.95, 1.0, gridY);
        float grid = max(gridX, gridY) * gridIntensity;

        finalColor.rgb *= (1.0 - grid);
        
        vec2 cuv = uv * 2.0 - 1.0;
        float vignette = smoothstep(1.5, 0.2, length(cuv) * vignetteAmount);
        finalColor.rgb *= vignette;

        gl_FragColor = finalColor * scanline * flicker;
      }
    `
  }
  crtPass = new ShaderPass(CRTShader)
  crtPass.renderToScreen = true
  composer.addPass(crtPass)

  animate()
}

const animate = () => {
  animationId = requestAnimationFrame(animate)
  updateUICanvas() 
  
  if (crtPass) {
    crtPass.uniforms.time.value = performance.now() / 1000
  }
  
  composer.render()
}

const handleResize = () => {
  if (!renderer) return
  renderer.setSize(window.innerWidth, window.innerHeight)
  crtPass.uniforms.resolution.value.set(window.innerWidth, window.innerHeight)
  pixelatePass.uniforms.resolution.value.set(window.innerWidth, window.innerHeight)
}

// VUE
onMounted(() => {
  window.addEventListener('keydown', handleKeydown)
  window.addEventListener('resize', handleResize)
  setTimeout(() => { hiddenInput.value?.focus() }, 50)
  initThreeJS()
  setTimeout(() => { isPoweredOn.value = true }, 150)
})

onUnmounted(() => {
  window.removeEventListener('keydown', handleKeydown)
  window.removeEventListener('resize', handleResize)
  cancelAnimationFrame(animationId)
  if (renderer) renderer.dispose()
})
</script>

<style scoped>
.webgl-terminal-wrapper {
  width: 100vw;
  height: 100vh;
  background: #000;
  overflow: hidden;
  position: relative;
}

.gl-canvas {
  width: 100%;
  height: 100%;
  display: block;
}

/* Инпут физически есть на странице, чтобы работала клавиатура на смартфонах,
   но мы скрываем его визуально за пределы экрана */
.hidden-input {
  position: absolute;
  top: -100px;
  left: -100px;
  opacity: 0;
  pointer-events: none;
}

.gl-canvas {
  width: 100%;
  height: 100%;
  display: block;
  opacity: 0; 
}

.gl-canvas.is-on {
  animation: turn-on 3s linear forwards;
}

/* анимация включения CRT */
@keyframes turn-on {
  0% { transform: scale(1, 0.8); filter: brightness(30) grayscale(1); opacity: 1; }
  3.5% { transform: scale(1, 0.8) translateY(100%); }
  3.6% { transform: scale(1, 0.8) translateY(-100%); opacity: 1; }
  9% { transform: scale(1.3, 0.6) translateY(100%); filter: brightness(30) grayscale(1); opacity: 0; }
  11% { transform: scale(1, 1); filter: contrast(0) brightness(0); opacity: 0; }
  100% { transform: scale(1, 1); filter: contrast(1) brightness(1); opacity: 1; }
}
</style>