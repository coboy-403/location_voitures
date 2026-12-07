// =====================================================
// GESTCAR - API HELPER
// =====================================================

const Api = {

    // =================================================
    // GET
    // =================================================

    async get(url) {

        const response =
            await fetch(url, {

                method: "GET",

                credentials: "include",

                headers: {
                    "Accept":
                        "application/json"
                },

                cache: "no-store"
            });


        return this.handleResponse(response);
    },


    // =================================================
    // POST
    // =================================================

    async post(url, data = null) {

        const options = {

            method: "POST",

            credentials: "include",

            headers: {
                "Accept":
                    "application/json"
            }
        };


        if (data instanceof FormData) {

            options.body = data;

        } else if (data !== null) {

            options.headers[
                "Content-Type"
            ] = "application/json";

            options.body =
                JSON.stringify(data);
        }


        const response =
            await fetch(
                url,
                options
            );


        return this.handleResponse(response);
    },


    // =================================================
    // PUT
    // =================================================

    async put(url, data = null) {

        const options = {

            method: "PUT",

            credentials: "include",

            headers: {
                "Accept":
                    "application/json"
            }
        };


        if (data instanceof FormData) {

            options.body = data;

        } else if (data !== null) {

            options.headers[
                "Content-Type"
            ] = "application/json";

            options.body =
                JSON.stringify(data);
        }


        const response =
            await fetch(
                url,
                options
            );


        return this.handleResponse(response);
    },


    // =================================================
    // DELETE
    // =================================================

    async delete(url, data = null) {

        const options = {

            method: "DELETE",

            credentials: "include",

            headers: {
                "Accept":
                    "application/json"
            }
        };


        if (data instanceof FormData) {

            options.body = data;

        } else if (data !== null) {

            options.headers[
                "Content-Type"
            ] = "application/json";

            options.body =
                JSON.stringify(data);
        }


        const response =
            await fetch(
                url,
                options
            );


        return this.handleResponse(response);
    },


    // =================================================
    // RESPONSE HANDLER
    // =================================================

    async handleResponse(response) {

        let result;


        try {

            result =
                await response.json();

        } catch (error) {

            throw new Error(
                "Réponse serveur invalide."
            );
        }


        console.log(
            "API Response:",
            result
        );


        if (!response.ok) {

            throw new Error(
                result.message ||
                `Erreur HTTP ${response.status}`
            );
        }


        if (
            result.success === false
        ) {

            throw new Error(
                result.message ||
                "Une erreur est survenue."
            );
        }


        return result;
    }

};