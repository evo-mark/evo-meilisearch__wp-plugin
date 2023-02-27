import axios from "axios";

const instance = axios.create({
	timeout: 3000,
	responseType: "json",
});

export const useMeilisearch = () => {
	return instance;
};
