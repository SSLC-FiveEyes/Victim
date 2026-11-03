<div class="hac-chat" id="hac-chat">
  <button class="hac-chat-launch" type="button" aria-controls="hac-chat-panel" aria-expanded="false">
    <span class="hac-chat-launch-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><path d="M5 17.5v3l3.7-2h6.8a5 5 0 0 0 5-5v-4a5 5 0 0 0-5-5h-7a5 5 0 0 0-5 5v3a5 5 0 0 0 1.5 3.5Z" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/><path d="M8 10h8M8 13h5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg></span>
    <span>공항 이용 챗봇<small>무엇을 도와드릴까요?</small></span>
  </button>
  <section class="hac-chat-panel" id="hac-chat-panel" role="dialog" aria-labelledby="hac-chat-title" aria-describedby="hac-chat-description" hidden>
    <header class="hac-chat-header">
      <div class="hac-chat-header-mark" aria-hidden="true">✦</div>
      <div class="hac-chat-heading"><span>HANEUL AIRPORT</span><h2 id="hac-chat-title">하늘 공항 안내</h2><p id="hac-chat-description">공항 이용에 필요한 정보를 찾아드려요.</p></div>
      <button class="hac-chat-close" type="button" aria-label="챗봇 닫기">×</button>
    </header>
    <div class="hac-chat-content" id="hac-chat-content">
      <div class="hac-chat-greeting"><span class="hac-chat-avatar" aria-hidden="true">✦</span><div class="hac-chat-bubble"><strong>안녕하세요, 하늘 공항 안내입니다.</strong><p>궁금한 내용을 입력하거나 자주 찾는 메뉴를 선택해 주세요.</p></div></div>
      <div class="hac-chat-quick" aria-label="자주 찾는 안내">
        <button type="button" data-question="공항 주차와 교통 안내를 알려주세요">주차·교통</button>
        <button type="button" data-question="공항 편의시설을 알려주세요">편의시설</button>
        <button type="button" data-question="탑승 수속 안내를 알려주세요">탑승 안내</button>
        <button type="button" data-question="최근 공지사항을 알려주세요">공지사항</button>
        <button type="button" data-question="고객 문의는 어디서 하나요">고객 문의</button>
      </div>
      <div class="hac-chat-messages" id="hac-chat-messages" aria-live="polite" aria-relevant="additions"></div>
    </div>
    <div class="hac-chat-bottom">
      <p class="hac-chat-privacy"><?php if ((getenv('AIRPORT_CHATBOT_MODE') ?: 'mock') === 'ollama'): ?>질문과 공개 안내자료를 내부 AI 서비스에서 처리합니다.<?php elseif (getenv('AIRPORT_CHATBOT_MODE') === 'claude'): ?>질문은 답변 생성을 위해 외부 AI 서비스에 전달됩니다.<?php else: ?>공개 안내자료를 검색해 답변합니다.<?php endif; ?> 개인정보는 입력하지 말아 주세요. 대화 내용은 사이트에 저장되지 않습니다.</p>
      <form class="hac-chat-form" id="hac-chat-form">
        <label class="sr-only" for="hac-chat-input">궁금한 내용 입력</label>
        <textarea id="hac-chat-input" name="message" rows="1" maxlength="300" placeholder="궁금한 내용을 입력해 주세요" required></textarea>
        <button class="hac-chat-send" type="submit" aria-label="질문 보내기"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m4 11 16-7-5.5 16-3-6-7.5-3ZM11.5 14 20 4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg></button>
      </form>
      <p class="hac-chat-caption">답변을 확인하고 중요한 내용은 안내 페이지에서 다시 살펴봐 주세요.</p>
    </div>
  </section>
</div>
