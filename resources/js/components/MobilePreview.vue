<template>
  <div class="flex justify-center">
    <div class="w-72 h-[500px] border-8 border-gray-800 rounded-[3rem] overflow-hidden relative bg-[#e5ddd5] shadow-xl">
      <!-- Status bar -->
      <div class="bg-[#075e54] h-6 w-full text-white text-[10px] flex items-center px-4 justify-between">
        <span>WAUTO Chat</span>
        <span>12:34</span>
      </div>

      <!-- Content -->
      <div class="p-3">
        <div class="flex flex-col space-y-4">
          <!-- Language Tabs -->
          <div class="flex bg-white rounded-lg p-1 shadow-sm text-xs mb-2">
            <button
              v-for="l in ['en', 'ms', 'zh']"
              :key="l"
              @click="activeLang = l"
              :class="activeLang === l ? 'bg-green-500 text-white' : 'text-gray-600'"
              class="flex-1 py-1 rounded"
            >
              {{ l.toUpperCase() }}
            </button>
          </div>

          <!-- Message Bubble -->
          <div v-if="flow.content[activeLang].text" class="bg-white p-2 rounded-lg rounded-tl-none shadow-sm text-sm relative self-start max-w-[85%]">
            <p class="whitespace-pre-wrap">{{ flow.content[activeLang].text }}</p>
            <span class="text-[10px] text-gray-400 block text-right mt-1">12:34</span>
          </div>

          <!-- Buttons -->
          <div v-for="(opt, i) in flow.options[activeLang]" :key="i" class="bg-white text-blue-500 text-center py-2 rounded-lg shadow-sm text-sm font-medium border-t first:border-t-0">
            {{ opt || 'Button Text' }}
          </div>
        </div>
      </div>

      <!-- Input area -->
      <div class="absolute bottom-0 w-full p-2 bg-gray-100 flex items-center">
        <div class="bg-white flex-1 h-8 rounded-full px-3 text-xs flex items-center text-gray-400">
          Type a message
        </div>
        <div class="ml-2 w-8 h-8 bg-[#128c7e] rounded-full flex items-center justify-center text-white">
          ➤
        </div>
      </div>
    </div>
  </div>
</template>

<script>
export default {
  props: ['flow'],
  data() {
    return {
      activeLang: 'en'
    };
  }
};
</script>
