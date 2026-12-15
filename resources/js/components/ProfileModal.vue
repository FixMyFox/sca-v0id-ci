<template>
    <div v-if="isOpen" class="fixed inset-0 z-[100] flex items-center justify-center p-4 bg-black/80 backdrop-blur-sm">
        <div class="bg-[#050505] border border-[#222] w-full max-w-md flex flex-col font-mono uppercase text-sm text-white shadow-2xl">
            
            <div class="p-3 border-b border-[#222] flex justify-between items-center text-[#555] bg-black/50">
                <span>--- SYS_USER_CONFIG ---</span>
                <button @click="closeModal" class="hover:text-white transition-colors">[ X ]</button>
            </div>
            
            <div class="p-6 space-y-6 overflow-y-auto custom-scrollbar max-h-[80vh]">
                
                <div class="flex flex-col items-center gap-4">
                    <div class="w-32 h-32 border border-[#222] flex items-center justify-center overflow-hidden isolated-element grayscale hover:grayscale-0 transition-all duration-300">
                        <img v-if="avatarPreview" :src="avatarPreview" class="w-full h-full object-cover">
                        <img v-else-if="authStore.user?.avatar_path" :src="`/storage/${authStore.user.avatar_path}`" class="w-full h-full object-cover">
                        <span v-else class="text-4xl text-[#555]">{{ form.name.charAt(0) || 'U' }}</span>
                    </div>
                    
                    <label class="cursor-pointer text-[#555] hover:text-white border border-dashed border-[#222] hover:border-[#555] px-4 py-1 transition-colors text-xs">
                        [ UPLOAD_NEW_AVATAR ]
                        <input type="file" class="hidden" accept="image/*" @change="handleAvatarChange">
                    </label>
                </div>

                <div class="space-y-4">
                    <div>
                        <label class="text-[#555] text-xs block mb-1">CALLSIGN (ID):</label>
                        <input v-model="form.name" type="text" class="w-full bg-transparent border-b border-[#333] px-1 py-1 outline-none focus:border-[#555] text-white transition-colors">
                    </div>
                    
                    <div class="pt-4 border-t border-[#222] space-y-4">
                        <div class="text-[#555] text-xs">> SECURITY_OVERRIDE (Optional)</div>
                        
                        <div>
                            <label class="text-[#555] text-xs block mb-1">CURRENT_KEY:</label>
                            <input v-model="form.current_password" type="password" class="w-full bg-transparent border-b border-[#333] px-1 py-1 outline-none focus:border-[#555] text-white transition-colors tracking-widest">
                        </div>
                        <div>
                            <label class="text-[#555] text-xs block mb-1">NEW_KEY:</label>
                            <input v-model="form.password" type="password" class="w-full bg-transparent border-b border-[#333] px-1 py-1 outline-none focus:border-[#555] text-white transition-colors tracking-widest">
                        </div>
                        <div>
                            <label class="text-[#555] text-xs block mb-1">CONFIRM_NEW_KEY:</label>
                            <input v-model="form.password_confirmation" type="password" class="w-full bg-transparent border-b border-[#333] px-1 py-1 outline-none focus:border-[#555] text-white transition-colors tracking-widest">
                        </div>
                    </div>
                </div>

                <div v-if="errorMessage" class="text-[#ff3333] text-xs text-center">> ERR: {{ errorMessage }}</div>
                <div v-if="successMessage" class="text-white text-xs text-center">> SYS: {{ successMessage }}</div>

                <button @click="saveProfile" :disabled="isSaving" class="w-full border border-[#333] text-[#555] hover:text-white hover:border-[#555] py-2 transition-colors disabled:opacity-30 mt-4">
                    {{ isSaving ? 'PROCESSING_DATA...' : '[ COMMIT_CHANGES ]' }}
                </button>
            </div>
        </div>
    </div>
</template>

<script setup>
import { ref, watch } from 'vue';
import { useAuthStore } from '../stores/auth';
import axios from 'axios';

const props = defineProps({ isOpen: Boolean });
const emit = defineEmits(['close']);
const authStore = useAuthStore();

const form = ref({ name: '', current_password: '', password: '', password_confirmation: '' });
const avatarFile = ref(null);
const avatarPreview = ref(null);
const isSaving = ref(false);
const errorMessage = ref('');
const successMessage = ref('');

// Сброс формы при открытии
watch(() => props.isOpen, (newVal) => {
    if (newVal && authStore.user) {
        form.value.name = authStore.user.name;
        form.value.current_password = '';
        form.value.password = '';
        form.value.password_confirmation = '';
        avatarFile.value = null;
        avatarPreview.value = null;
        errorMessage.value = '';
        successMessage.value = '';
    }
});

const handleAvatarChange = (e) => {
    const file = e.target.files[0];
    if (file) {
        avatarFile.value = file;
        avatarPreview.value = URL.createObjectURL(file);
    }
};

const saveProfile = async () => {
    isSaving.value = true;
    errorMessage.value = '';
    successMessage.value = '';
    
    const formData = new FormData();
    formData.append('name', form.value.name);
    if (avatarFile.value) formData.append('avatar', avatarFile.value);
    
    if (form.value.password) {
        formData.append('current_password', form.value.current_password);
        formData.append('password', form.value.password);
        formData.append('password_confirmation', form.value.password_confirmation);
    }

    try {
        const response = await axios.post('/api/user/profile', formData, {
            headers: { 'Content-Type': 'multipart/form-data' }
        });
        await authStore.fetchUser();
        successMessage.value = 'DATA_OVERWRITTEN_SUCCESSFULLY';
        setTimeout(closeModal, 1500);
    } catch (error) {
        errorMessage.value = error.response?.data?.message || 'DATA_CORRUPTION_DETECTED';
    } finally {
        isSaving.value = false;
    }
};

const closeModal = () => {
    emit('close');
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
</style>