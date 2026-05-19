<template>
  <div class="p-4 max-w-6xl mx-auto">
    <div class="flex justify-between items-center mb-6">
      <h1 class="text-2xl font-bold">Trilingual Bot Flow Editor</h1>
      <button
        @click="saveFlow"
        :disabled="hasErrors || saving"
        class="bg-blue-600 text-white px-6 py-2 rounded disabled:opacity-50"
      >
        {{ saving ? 'Saving...' : 'Save Flow' }}
      </button>
    </div>

    <div class="mb-6">
      <label class="block font-medium mb-1">Trigger Key</label>
      <input v-model="flow.trigger_key" type="text" class="w-full border rounded p-2" placeholder="e.g. welcome">
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
      <!-- English -->
      <div class="border rounded p-4 bg-gray-50">
        <h2 class="font-bold mb-4 border-b pb-2">🇬🇧 English</h2>
        <div class="mb-4">
          <label class="block text-sm mb-1">Text Content</label>
          <textarea v-model="flow.content.en.text" class="w-full border rounded p-2 h-32"></textarea>
        </div>
        <div class="mb-4">
          <label class="block text-sm mb-1">Fallback Message</label>
          <input v-model="flow.content.en.fallback" type="text" class="w-full border rounded p-2">
        </div>
        <div>
          <label class="block text-sm mb-1">Options (Buttons)</label>
          <div v-for="(opt, index) in flow.options.en" :key="index" class="flex mb-2">
            <input
              v-model="flow.options.en[index]"
              type="text"
              class="flex-1 border rounded p-2 mr-2"
              :class="{'border-red-500': opt.length > 20}"
            >
            <button @click="removeOption('en', index)" class="text-red-500">×</button>
          </div>
          <button @click="addOption('en')" class="text-blue-500 text-sm font-medium">+ Add Option</button>
          <p v-if="hasLongButtons('en')" class="text-red-500 text-xs mt-1">WhatsApp buttons max 20 chars!</p>
        </div>
      </div>

      <!-- Bahasa Malaysia -->
      <div class="border rounded p-4 bg-gray-50">
        <h2 class="font-bold mb-4 border-b pb-2">🇲🇾 Bahasa Malaysia</h2>
        <div class="mb-4">
          <label class="block text-sm mb-1">Text Content</label>
          <textarea v-model="flow.content.ms.text" class="w-full border rounded p-2 h-32"></textarea>
        </div>
        <div class="mb-4">
          <label class="block text-sm mb-1">Fallback Message</label>
          <input v-model="flow.content.ms.fallback" type="text" class="w-full border rounded p-2">
        </div>
        <div>
          <label class="block text-sm mb-1">Options (Buttons)</label>
          <div v-for="(opt, index) in flow.options.ms" :key="index" class="flex mb-2">
            <input
              v-model="flow.options.ms[index]"
              type="text"
              class="flex-1 border rounded p-2 mr-2"
              :class="{'border-red-500': opt.length > 20}"
            >
            <button @click="removeOption('ms', index)" class="text-red-500">×</button>
          </div>
          <button @click="addOption('ms')" class="text-blue-500 text-sm font-medium">+ Add Option</button>
          <p v-if="hasLongButtons('ms')" class="text-red-500 text-xs mt-1">WhatsApp buttons max 20 chars!</p>
        </div>
      </div>

      <!-- Chinese -->
      <div class="border rounded p-4 bg-gray-50">
        <h2 class="font-bold mb-4 border-b pb-2">🇨🇳 中文 (Chinese)</h2>
        <div class="mb-4">
          <label class="block text-sm mb-1">Text Content</label>
          <textarea v-model="flow.content.zh.text" class="w-full border rounded p-2 h-32"></textarea>
        </div>
        <div class="mb-4">
          <label class="block text-sm mb-1">Fallback Message</label>
          <input v-model="flow.content.zh.fallback" type="text" class="w-full border rounded p-2">
        </div>
        <div>
          <label class="block text-sm mb-1">Options (Buttons)</label>
          <div v-for="(opt, index) in flow.options.zh" :key="index" class="flex mb-2">
            <input
              v-model="flow.options.zh[index]"
              type="text"
              class="flex-1 border rounded p-2 mr-2"
              :class="{'border-red-500': opt.length > 20}"
            >
            <button @click="removeOption('zh', index)" class="text-red-500">×</button>
          </div>
          <button @click="addOption('zh')" class="text-blue-500 text-sm font-medium">+ Add Option</button>
          <p v-if="hasLongButtons('zh')" class="text-red-500 text-xs mt-1">WhatsApp buttons max 20 chars!</p>
        </div>
      </div>
    </div>

    <!-- Preview -->
    <div class="mt-12 border-t pt-8">
      <h2 class="text-xl font-bold mb-6">Mobile Preview</h2>
      <mobile-preview :flow="flow" />
    </div>
  </div>
</template>

<script>
import MobilePreview from './MobilePreview.vue';
import axios from 'axios';

export default {
  components: { MobilePreview },
  props: {
    tenantId: {
      type: [Number, String],
      required: true
    }
  },
  data() {
    return {
      saving: false,
      flow: {
        trigger_key: '',
        content: {
          en: { text: '', fallback: '' },
          ms: { text: '', fallback: '' },
          zh: { text: '', fallback: '' }
        },
        options: {
          en: [],
          ms: [],
          zh: []
        }
      }
    };
  },
  computed: {
    hasErrors() {
      return this.hasLongButtons('en') || this.hasLongButtons('ms') || this.hasLongButtons('zh') || !this.flow.trigger_key;
    }
  },
  methods: {
    addOption(lang) {
      if (this.flow.options[lang].length < 3) {
        this.flow.options[lang].push('');
      } else {
        alert('WhatsApp Interactive Buttons limited to 3.');
      }
    },
    removeOption(lang, index) {
      this.flow.options[lang].splice(index, 1);
    },
    hasLongButtons(lang) {
      return this.flow.options[lang].some(opt => opt.length > 20);
    },
    async saveFlow() {
      this.saving = true;
      try {
        await axios.post('/api/bot-flows/update-or-create', {
          tenant_id: this.tenantId,
          ...this.flow
        });
        alert('Flow saved successfully!');
      } catch (e) {
        alert('Failed to save flow.');
      } finally {
        this.saving = false;
      }
    }
  }
};
</script>
