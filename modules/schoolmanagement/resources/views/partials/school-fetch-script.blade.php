{{-- window.schoolFetch(method, url, body): JSON request; throws an Error with a readable message. --}}
@pushOnce('scripts')
<script>
window.schoolFetch = async function (method, url, body = {}) {
    const fallback = @js(bi('Something went wrong.'));
    let response;
    try {
        response = await fetch(url, {
            method,
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            },
            body: JSON.stringify(body),
        });
    } catch (e) {
        throw new Error(@js(bi('No connection. Try again.')));
    }
    const data = await response.json().catch(() => ({}));
    if (! response.ok) {
        const error = new Error(Object.values(data.errors || {}).flat()[0] || data.message || fallback);
        error.status = response.status;
        throw error;
    }
    return data;
};
</script>
@endPushOnce
