import { useMemo } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import { withConditional } from '../../conditional';
import PostQuery from '../../post-query';
import { PostFieldSelector } from './post-field-selector';
import { PostValueSelector } from './post-value-selector';

const PostFilterRules = withConditional({
    FieldComponent: PostFieldSelector,
    ValueComponent: PostValueSelector,
    modalTitle: __('Post Filter', 'post-expirator'),
    modalDescription: __('Create filters to query specific posts based on rules.', 'post-expirator'),
    buttonText: __('Edit rules', 'post-expirator'),
    defaultField: '',
});

const convertLegacyRules = (settings, firstPost, currentPost) => {
    const groups = [];
    const addGroup = (rules) => {
        if (rules.length > 0) {
            groups.push({ or: rules });
        }
    };

    for (const [setting, property] of [
        ['postType', 'type'],
        ['postStatus', 'status'],
        ['postId', 'id'],
        ['postAuthor', 'author.id'],
    ]) {
        const post = setting === 'postType' ? firstPost : currentPost;
        addGroup((settings[setting] ?? []).map((value) => ({
            '==': [{ var: `{{${post}.${property}}}` }, value],
        })));
    }

    // Match any selected term across the configured taxonomies, just like the legacy filter.
    const termRules = [];
    for (const term of settings.postTerms ?? []) {
        const match = /^([a-z0-9_-]+):([1-9][0-9]*)$/.exec(term);
        if (!match) {
            return null;
        }
        const [, taxonomy, termId] = match;
        termRules.push({ in: [termId, { var: `{{${currentPost}.terms.${taxonomy}.term_id}}` }] });
    }
    addGroup(termRules);

    return groups.length === 0 ? undefined : { and: groups };
};

const PostFilter = (props) => {
    const { defaultValue, stepScopedVariables } = props;
    const posts = stepScopedVariables?.filter((variable) => variable.type === 'post') ?? [];
    const firstPost = posts[0]?.name;
    const currentPost = posts.find(({ name }) => name.endsWith('.postAfter'))?.name ?? firstPost;
    const value = useMemo(() => {
        if (defaultValue?.json != null || !firstPost || !defaultValue) {
            return defaultValue;
        }
        const json = convertLegacyRules(defaultValue, firstPost, currentPost);
        // Returning null keeps a legacy filter editable when its term expression cannot be converted.
        return json === null ? null : { ...defaultValue, json };
    }, [defaultValue, firstPost, currentPost]);

    if (value === null || (!firstPost && defaultValue?.json == null && defaultValue?.postType)) {
        return <PostQuery {...props} />;
    }

    return <PostFilterRules {...props} defaultValue={value} />;
};

export default PostFilter;
