<template>
    <div v-if="isOpen && user" class="fixed inset-0 z-[100] flex items-center justify-center p-4 bg-black/80 backdrop-blur-sm" @click.self="$emit('close')">
        <div class="bg-[#050505] border border-[#222] w-full max-w-sm flex flex-col font-mono uppercase text-sm text-white shadow-2xl">
            
            <div class="p-3 border-b border-[#222] flex justify-between items-center text-[#555] bg-black/50">
                <span>--- ENTITY_DOSSIER ---</span>
                <button @click="$emit('close')" class="hover:text-white transition-colors">[ X ]</button>
            </div>
            
            <div class="p-8 flex flex-col items-center gap-6 relative overflow-hidden">
                <div class="absolute top-4 left-4 text-[#222] text-[10px] pointer-events-none">ID: {{ user.id }}</div>
                <div class="absolute bottom-4 right-4 text-[#222] text-[10px] pointer-events-none">STATUS: ACTIVE</div>

                <div class="w-32 h-32 border border-[#222] flex items-center justify-center overflow-hidden isolated-element grayscale hover:grayscale-0 transition-all duration-300">
                    <img v-if="user.avatar_path" :src="`/storage/${user.avatar_path}`" class="w-full h-full object-cover">
                    <span v-else class="text-4xl text-[#555]">{{ user.name.charAt(0) }}</span>
                </div>
                
                <div class="text-center w-full">
                    <div class="text-[#555] text-xs mb-1">CALLSIGN:</div>
                    <div class="text-xl text-white break-words border-b border-[#222] pb-2">{{ user.name }}</div>
                </div>

                <div class="w-full flex justify-between text-xs mt-4">
                    <span class="text-[#555]">ACCESS_LEVEL:</span>
                    <span class="text-white">{{ user.pivot?.is_admin ? 'SYS_ADMIN' : 'STANDARD_USER' }}</span>
                </div>
            </div>
            
            <div class="p-4 border-t border-[#222] bg-black/50">
                <button @click="$emit('close')" class="w-full border border-[#333] text-[#555] hover:text-white hover:border-[#555] py-1 transition-colors">
                    [ CLOSE_DOSSIER ]
                </button>
            </div>
        </div>
    </div>
</template>

<script setup>
defineProps({ 
    isOpen: Boolean,
    user: Object 
});
defineEmits(['close']);
</script>

<style scoped>
.isolated-element {
    isolation: isolate; 
    position: relative; 
    z-index: 1;         
    mix-blend-mode: normal !important; 
}
</style>