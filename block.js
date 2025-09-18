const { registerBlockType } = wp.blocks;
const { TextControl, SelectControl, Button } = wp.components;
const { useState } = wp.element;
const { dispatch } = wp.data;
const { createBlock } = wp.blocks;

registerBlockType('ai/image-generator', {
    title: 'AI Image Generator',
    icon: 'format-image',
    category: 'widgets',
    attributes: {
        prompt: { type: 'string', default: '' },
        style: { type: 'string', default: 'Realistic' },
        count: { type: 'number', default: 1 },
    },
    edit: (props) => {
        const { attributes, setAttributes, clientId } = props;
        const [images, setImages] = useState([]);
        const [loading, setLoading] = useState(false);

        const generateImages = () => {
            setLoading(true);
            fetch(aiImage.ajaxurl, {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `action=ai_generate_block_images&_ajax_nonce=${aiImage.nonce}&prompt=${encodeURIComponent(attributes.prompt)}&style=${attributes.style}&count=${attributes.count}`
            })
            .then(res => res.json())
            .then(data => {
                if (Array.isArray(data)) {
                    setImages(data);
                } else if (data.error) {
                    alert(`⚠️ ${data.error}`);
                }
                setLoading(false);
            })
            .catch(() => {
                alert("❌ خطا در ارتباط با سرور");
                setLoading(false);
            });
        };

        const insertToContent = (url) => {
            const block = createBlock('core/image', { url });
            dispatch('core/block-editor').insertBlocks(block, undefined, clientId);
        };

        const setAsFeatured = (url) => {
            // AJAX برای ست کردن تصویر شاخص محصول
            fetch(aiImage.ajaxurl, {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `action=ai_set_product_thumbnail&_ajax_nonce=${aiImage.nonce}&image_url=${encodeURIComponent(url)}&post_id=${aiImage.postId}`
            }).then(() => alert('تصویر شاخص ست شد!'));
        };

        const addToGallery = (url) => {
            // AJAX برای اضافه کردن به گالری محصول
            fetch(aiImage.ajaxurl, {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `action=ai_add_product_gallery&_ajax_nonce=${aiImage.nonce}&image_url=${encodeURIComponent(url)}&post_id=${aiImage.postId}`
            }).then(() => alert('تصویر به گالری اضافه شد!'));
        };

        return (
            <div>
                <TextControl
                    label="متن تصویر"
                    value={attributes.prompt}
                    onChange={(val) => setAttributes({ prompt: val })}
                />
                <SelectControl
                    label="سبک"
                    value={attributes.style}
                    options={[
                        { label: 'واقعی', value: 'Realistic' },
                        { label: 'کارتونی', value: 'Cartoon' },
                        { label: 'مینیمال', value: 'Minimal' },
                        { label: 'دیجیتال آرت', value: 'Digital Art' }
                    ]}
                    onChange={(val) => setAttributes({ style: val })}
                />
                <TextControl
                    type="number"
                    label="تعداد تصویر"
                    value={attributes.count}
                    onChange={(val) => setAttributes({ count: Math.max(1, parseInt(val) || 1) })}
                />
                <Button isPrimary onClick={generateImages} disabled={loading}>
                    {loading ? 'در حال تولید...' : 'تولید تصویر'}
                </Button>

                <div style={{display: 'grid', gridTemplateColumns: '1fr 1fr', gap: '10px', marginTop: '10px'}}>
                    {images.map((url, idx) => (
                        <div key={idx} style={{border:'1px solid #ddd', padding:'5px', borderRadius:'4px'}}>
                            <img src={url} style={{width:'100%', marginBottom:'5px'}} />
                            <Button isSecondary onClick={() => insertToContent(url)} style={{marginBottom:'5px', width:'100%'}}>
                                افزودن به توضیحات
                            </Button>
                            <Button isSecondary onClick={() => addToGallery(url)} style={{marginBottom:'5px', width:'100%'}}>
                                افزودن به گالری محصول
                            </Button>
                            <Button isSecondary onClick={() => setAsFeatured(url)} style={{width:'100%'}}>
                                تنظیم به‌عنوان تصویر شاخص
                            </Button>
                        </div>
                    ))}
                </div>
            </div>
        );
    },
    save: () => null
});
