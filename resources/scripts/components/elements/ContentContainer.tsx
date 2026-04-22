import styled from 'styled-components/macro';
import { breakpoint } from '@/theme';
import tw from 'twin.macro';

const ContentContainer = styled.div`
    max-width: 1200px;
    ${tw`mx-4`};
    color: #ffffff;

    ${breakpoint('xl')`
        ${tw`mx-auto`};
    `};

    p {
        color: inherit;
    }
`;
ContentContainer.displayName = 'ContentContainer';

export default ContentContainer;
