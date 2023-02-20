import axios from "axios";

const instance = axios.create({
	baseURL: window.$meilisearch.restUrl,
	timeout: 3000,
	responseType: "json",
	withCredentials: true,
	headers: {
		"X-WP-Nonce": window.$meilisearch.restNonce,
	},
});

export const useApi = () => {
	return instance;
};
