import './bootstrap';
import Vue from 'vue';
import TrilingualEditor from './components/TrilingualEditor.vue';

Vue.component('trilingual-editor', TrilingualEditor);

const app = new Vue({
    el: '#app'
});
