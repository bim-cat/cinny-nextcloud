<!-- SPDX-License-Identifier: AGPL-3.0-or-later -->

<script setup>
import axios from '@nextcloud/axios'
import { showError, showSuccess } from '@nextcloud/dialogs'
import { loadState } from '@nextcloud/initial-state'
import { t } from '@nextcloud/l10n'
import { generateUrl } from '@nextcloud/router'
import { computed, reactive, ref } from 'vue'
import NcButton from '@nextcloud/vue/components/NcButton'
import NcCheckboxRadioSwitch from '@nextcloud/vue/components/NcCheckboxRadioSwitch'
import NcNoteCard from '@nextcloud/vue/components/NcNoteCard'
import NcSettingsSection from '@nextcloud/vue/components/NcSettingsSection'
import NcTextArea from '@nextcloud/vue/components/NcTextArea'

const version = CINNY_VERSION

const labels = {
	homeservers: t('cinny', 'Homeservers'),
	featured_spaces: t('cinny', 'Featured spaces'),
	featured_rooms: t('cinny', 'Featured rooms'),
	featured_servers: t('cinny', 'Servers with public rooms'),
	sso_frame_domains: t('cinny', 'Domains of the login pages'),
	custom_json: t('cinny', 'Content of config.json'),
}

const saved = loadState('cinny', 'settings')
const lists = Object.keys(saved).filter((key) => Array.isArray(saved[key]))

/**
 * Lists are edited as text with one entry per line
 *
 * @param {object} settings as returned by the server
 */
function toForm(settings) {
	return Object.fromEntries(Object.entries(settings)
		.map(([key, value]) => [key, Array.isArray(value) ? value.join('\n') : value]))
}

const form = reactive(toForm(saved))
const useCustomJson = ref(saved.custom_json !== '')
const saving = ref(false)
const invalid = ref('')

const customJsonValid = computed(() => {
	try {
		const config = JSON.parse(form.custom_json)
		return typeof config === 'object' && config !== null && !Array.isArray(config)
	} catch {
		return false
	}
})

/**
 * @param {boolean} enabled whether to use the custom configuration
 */
function toggleCustomJson(enabled) {
	useCustomJson.value = enabled
	if (enabled && form.custom_json === '') {
		form.custom_json = JSON.stringify(loadState('cinny', 'client_config'), null, 2)
	}
}

/**
 * Save all settings
 */
async function save() {
	const settings = { ...form }
	for (const key of lists) {
		settings[key] = form[key].split('\n').map((line) => line.trim()).filter(Boolean)
	}
	if (!useCustomJson.value) {
		settings.custom_json = ''
	}

	saving.value = true
	invalid.value = ''
	try {
		const { data } = await axios.put(generateUrl('/apps/cinny/settings'), { settings })
		Object.assign(form, toForm(data))
		showSuccess(t('cinny', 'Settings saved'))
	} catch (error) {
		invalid.value = error.response?.data?.invalid ?? ''
		showError(invalid.value
			? t('cinny', 'Invalid value: {setting}', { setting: labels[invalid.value] ?? invalid.value })
			: t('cinny', 'Could not save the settings'))
	} finally {
		saving.value = false
	}
}
</script>

<template>
	<form @submit.prevent="save">
		<template v-if="!useCustomJson">
			<NcSettingsSection
				:name="t('cinny', 'Homeservers')"
				:description="t('cinny', 'BC Chat is based on Cinny {version}.', { version })">
				<NcTextArea
					v-model="form.homeservers"
					:label="labels.homeservers"
					:error="invalid === 'homeservers'"
					:helper-text="t('cinny', 'One server name or URL per line. The first one is the default.')" />
				<NcCheckboxRadioSwitch v-model="form.allow_custom_homeservers" type="switch">
					{{ t('cinny', 'Allow users to enter other homeservers') }}
				</NcCheckboxRadioSwitch>
				<NcCheckboxRadioSwitch v-model="form.email_notifications" type="switch">
					{{ t('cinny', 'Offer email notifications') }}
				</NcCheckboxRadioSwitch>
			</NcSettingsSection>

			<NcSettingsSection
				:name="t('cinny', 'Explore communities')"
				:description="t('cinny', 'Suggestions on the explore page, one per line.')">
				<NcTextArea
					v-model="form.featured_spaces"
					:label="labels.featured_spaces"
					:error="invalid === 'featured_spaces'"
					placeholder="#space:example.org" />
				<NcTextArea
					v-model="form.featured_rooms"
					:label="labels.featured_rooms"
					:error="invalid === 'featured_rooms'"
					placeholder="#room:example.org" />
				<NcTextArea
					v-model="form.featured_servers"
					:label="labels.featured_servers"
					:error="invalid === 'featured_servers'"
					placeholder="example.org" />
				<NcCheckboxRadioSwitch v-model="form.featured_as_default" type="switch">
					{{ t('cinny', 'Show the explore page after login') }}
				</NcCheckboxRadioSwitch>
			</NcSettingsSection>
		</template>

		<NcSettingsSection
			:name="t('cinny', 'Single sign-on')"
			:description="t('cinny', 'By default, users leave Nextcloud for the login page of the homeserver and return afterwards.')">
			<NcCheckboxRadioSwitch v-model="form.sso_in_iframe" type="switch">
				{{ t('cinny', 'Show the login page inside of Nextcloud') }}
			</NcCheckboxRadioSwitch>
			<template v-if="form.sso_in_iframe">
				<NcNoteCard type="info">
					{{ t('cinny', 'The homeserver and the identity provider must allow being embedded by this Nextcloud.') }}
				</NcNoteCard>
				<NcTextArea
					v-model="form.sso_frame_domains"
					:label="labels.sso_frame_domains"
					:error="invalid === 'sso_frame_domains'"
					:helper-text="t('cinny', 'All domains involved in the login, including the homeserver. One per line.')"
					placeholder="https://login.example.org" />
			</template>
		</NcSettingsSection>

		<NcSettingsSection
			:name="t('cinny', 'Custom configuration')"
			:description="t('cinny', 'Replaces the homeserver and community settings with your own config.json for BC Chat.')">
			<NcCheckboxRadioSwitch
				:model-value="useCustomJson"
				type="switch"
				@update:model-value="toggleCustomJson">
				{{ t('cinny', 'Use a custom configuration') }}
			</NcCheckboxRadioSwitch>
			<NcTextArea
				v-if="useCustomJson"
				v-model="form.custom_json"
				class="cinny-custom-json"
				:label="labels.custom_json"
				:error="!customJsonValid"
				:helper-text="t('cinny', 'The option hashRouter is always set by this app.')" />
		</NcSettingsSection>

		<NcSettingsSection name="">
			<NcButton
				type="submit"
				variant="primary"
				:disabled="saving || (useCustomJson && !customJsonValid)">
				{{ t('cinny', 'Save') }}
			</NcButton>
		</NcSettingsSection>
	</form>
</template>

<style scoped>
.cinny-custom-json :deep(textarea) {
	height: 20em;
	font-family: monospace;
}
</style>
